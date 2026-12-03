<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ai\SuggestCategoryRequest;
use App\Jobs\GenerateInsight;
use App\Services\Ai\AiQuotaExceededException;
use App\Services\Ai\AiStatus;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\CategorySuggester;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AiController extends Controller
{
    /**
     * Saran kategori untuk form (tingkat aturan/koreksi/cache saja: instan & gratis, tanpa model).
     */
    public function suggestCategory(SuggestCategoryRequest $request, CategorySuggester $suggester): JsonResponse
    {
        $suggestion = $suggester->suggest($request->validated('note'), $request->validated('type'));

        return response()->json(['suggestion' => $suggestion ? [
            'category_id' => (string) $suggestion['category_id'],
            'name' => $suggestion['name'],
            'source' => $suggestion['source'],
        ] : null]);
    }

    public function insight(Request $request, AiUsageTracker $usage, AiStatus $status): RedirectResponse
    {
        if (! $status->enabled()) {
            return back()->with('error', 'AI sedang tidak aktif. Ringkasan otomatis tetap ditampilkan.');
        }

        try {
            $reservation = $usage->reserve($request->user(), 'insight');
        } catch (AiQuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }

        GenerateInsight::dispatch($request->user()->current_workspace_id, $reservation->id);

        return back()->with('success', 'Insight AI sedang dibuat. Muat ulang beberapa saat lagi.');
    }
}
