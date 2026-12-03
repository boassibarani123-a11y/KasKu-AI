<?php

namespace App\Services\Ai;

use App\Models\Category;
use App\Models\CategoryCorrection;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Kategorisasi bertingkat (hemat biaya):
 *  1. koreksi milik workspace (category_corrections) + aturan kata kunci;
 *  2. cache hasil model per teks deskripsi;
 *  3. (di CategorizeTransaction) panggil model hanya jika tingkat 1–2 tidak yakin.
 * Semua query otomatis dibatasi workspace aktif.
 */
class CategorySuggester
{
    public static function normalize(?string $text): string
    {
        $text = Str::of((string) $text)->lower()->ascii()
            ->replaceMatches('/\d+/', ' ')
            ->replaceMatches('/[^a-z\s&-]/', ' ')
            ->squish()
            ->limit(120, '');

        return (string) $text;
    }

    /**
     * Saran tanpa memanggil model.
     *
     * @return array{category_id: int, name: string, confidence: float, source: string}|null
     */
    public function suggest(?string $description, string $type): ?array
    {
        $key = self::normalize($description);
        if ($key === '') {
            return null;
        }

        // 1a. Koreksi user di workspace ini (paling dipercaya).
        $correction = CategoryCorrection::with('category')->where('type', $type)->where('description_key', $key)->first();
        if ($correction?->category) {
            return $this->result($correction->category, 1.0, 'correction');
        }

        // 1b. Aturan kata kunci; yakin hanya jika tepat satu kategori yang cocok.
        $matches = [];
        foreach (config("ai.keyword_rules.$type", []) as $categoryName => $keywords) {
            foreach ($keywords as $keyword) {
                if (preg_match('/(^|\s)'.preg_quote($keyword, '/').'(\s|$)/', $key)) {
                    $matches[$categoryName] = true;
                    break;
                }
            }
        }
        if (count($matches) === 1) {
            $category = Category::where('type', $type)->where('name', array_key_first($matches))->first();
            if ($category) {
                return $this->result($category, 0.9, 'rule');
            }
        }

        // 2. Cache hasil model sebelumnya untuk teks yang sama.
        $cachedId = Cache::get($this->cacheKey($type, $key));
        if ($cachedId && ($category = Category::where('type', $type)->find($cachedId))) {
            return $this->result($category, 0.8, 'cache');
        }

        return null;
    }

    public function remember(string $description, string $type, Category $category): void
    {
        $key = self::normalize($description);
        if ($key !== '') {
            Cache::put($this->cacheKey($type, $key), $category->id, now()->addDays((int) config('ai.cache_days')));
        }
    }

    /**
     * Simpan pilihan kategori eksplisit dari user sebagai koreksi workspace.
     */
    public function recordCorrection(?string $description, string $type, int $categoryId): void
    {
        $key = self::normalize($description);
        if ($key === '' || mb_strlen($key) < 3) {
            return;
        }

        $correction = CategoryCorrection::firstOrNew(['type' => $type, 'description_key' => $key]);
        $correction->hits = $correction->exists && $correction->category_id === $categoryId ? $correction->hits + 1 : 1;
        $correction->category_id = $categoryId;
        $correction->save();
    }

    private function cacheKey(string $type, string $key): string
    {
        $workspaceId = app(CurrentWorkspace::class)->id();

        return "ai:cat:{$workspaceId}:{$type}:".md5($key);
    }

    private function result(Category $category, float $confidence, string $source): array
    {
        return ['category_id' => $category->id, 'name' => $category->name, 'confidence' => $confidence, 'source' => $source];
    }
}
