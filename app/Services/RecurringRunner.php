<?php

namespace App\Services;

use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Services\Ai\CategorySuggester;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

/**
 * Mencatat transaksi rutin yang sudah jatuh tempo. Idempotent: setiap (template, tanggal) punya client_ref
 * UUID v5 yang deterministik, dan client_ref unik per workspace, jadi menjalankan ulang tidak menggandakan data.
 */
class RecurringRunner
{
    /** Batas pengejaran jadwal yang terlewat (mis. server mati lama). */
    private const MAX_CATCH_UP = 24;

    public function __construct(private CurrentWorkspace $workspace, private CategorySuggester $suggester) {}

    /** Jalankan semua template aktif yang jatuh tempo (semua workspace). Mengembalikan jumlah transaksi baru. */
    public function runDue(?Carbon $today = null): int
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $created = 0;

        RecurringTransaction::withoutGlobalScopes()
            ->where('active', true)
            ->whereDate('next_run_on', '<=', $today->toDateString())
            ->chunkById(100, function ($items) use ($today, &$created) {
                foreach ($items as $item) {
                    $created += $this->workspace->runAs($item->workspace_id, fn () => $this->run($item, $today));
                }
            });

        return $created;
    }

    /** Catat semua jadwal satu template sampai hari ini. Dipanggil di dalam workspace pemiliknya. */
    public function run(RecurringTransaction $item, ?Carbon $today = null): int
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $created = 0;

        DB::transaction(function () use ($item, $today, &$created) {
            $date = $item->next_run_on->copy();
            $steps = 0;

            while ($item->active && $date->lte($today) && $steps++ < self::MAX_CATCH_UP) {
                $ref = Uuid::uuid5(Uuid::NAMESPACE_URL, "kasku:recurring:{$item->id}:{$date->toDateString()}")->toString();

                $transaction = Transaction::firstOrCreate(['client_ref' => $ref], [
                    'user_id' => $item->user_id,
                    'type' => $item->type,
                    'amount' => $item->amount,
                    'transaction_date' => $date->toDateString(),
                    'wallet' => $item->wallet,
                    'note' => $item->note,
                    'source' => 'recurring',
                    ...$this->category($item),
                ]);

                if ($transaction->wasRecentlyCreated) {
                    $created++;
                }

                $item->last_run_on = $date;
                $date = $item->occurrenceAfter($date);
            }

            $item->next_run_on = $date;
            $item->save();
        });

        return $created;
    }

    /** Kategori dari template (jika masih ada dan cocok), atau dari aturan kata kunci. Tanpa model AI. */
    private function category(RecurringTransaction $item): array
    {
        if ($item->category_id && Category::whereKey($item->category_id)->where('type', $item->type)->exists()) {
            return ['category_id' => $item->category_id, 'categorized_by' => 'user'];
        }

        $suggestion = $this->suggester->suggest($item->note, $item->type);

        return $suggestion ? ['category_id' => $suggestion['category_id'], 'categorized_by' => 'rule'] : [];
    }
}
