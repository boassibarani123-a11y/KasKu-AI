<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsInWorkspace;
use App\Models\AiUsage;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\Ai\AiInvalidResponseException;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\CategorySuggester;
use App\Services\Ai\Contracts\AiProvider;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CategorizeTransaction implements ShouldQueue
{
    use Queueable, RunsInWorkspace;

    public int $tries = 1;

    public int $timeout = 240; // 2 percobaan model x AI_TIMEOUT, di bawah retry_after queue

    public function __construct(public int $transactionId, public int $workspaceId, public ?int $usageId = null) {}

    public function handle(AiProvider $ai, CategorySuggester $suggester, AiUsageTracker $tracker): void
    {
        $this->inWorkspace($this->workspaceId, function () use ($ai, $suggester, $tracker) {
            $transaction = Transaction::find($this->transactionId);
            $usage = $this->usageId ? AiUsage::find($this->usageId) : null;

            if (! $transaction || $transaction->category_id) {
                $tracker->complete($usage, 'ok', $ai->name(), $ai->model(), microtime(true));

                return;
            }

            $categories = Category::where('type', $transaction->type)->pluck('name', 'id');
            $started = microtime(true);

            try {
                $result = $ai->categorize((string) $transaction->note, $transaction->type, $categories->values()->all());
                $categoryId = $categories->search($result['category']);
                $category = $categoryId ? Category::find($categoryId) : null;

                if ($category) {
                    $transaction->forceFill(['category_id' => $category->id, 'categorized_by' => 'ai'])->saveQuietly();
                    $suggester->remember((string) $transaction->note, $transaction->type, $category);
                }
                $tracker->complete($usage, 'ok', $ai->name(), $ai->model(), $started);
            } catch (AiInvalidResponseException) {
                // Output tidak valid setelah retry: fallback ke "Lainnya".
                $fallback = Category::where('type', $transaction->type)->where('name', 'Lainnya')->first();
                if ($fallback) {
                    $transaction->forceFill(['category_id' => $fallback->id, 'categorized_by' => 'fallback'])->saveQuietly();
                }
                $tracker->complete($usage, 'invalid', $ai->name(), $ai->model(), $started);
            } catch (AiUnavailableException) {
                $tracker->complete($usage, 'unavailable', $ai->name(), $ai->model(), $started);
            }
        });
    }
}
