<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsInWorkspace;
use App\Models\AiUsage;
use App\Models\ReceiptScan;
use App\Services\Ai\AiInvalidResponseException;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\CategorySuggester;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Ocr\OcrEngine;
use App\Services\Ai\ReceiptHeuristics;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessReceiptScan implements ShouldQueue
{
    use Queueable, RunsInWorkspace;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public int $scanId, public int $workspaceId, public ?int $usageId = null) {}

    public function handle(OcrEngine $ocr, AiProvider $ai, ReceiptHeuristics $heuristics, CategorySuggester $suggester, AiUsageTracker $tracker): void
    {
        $this->inWorkspace($this->workspaceId, function () use ($ocr, $ai, $heuristics, $suggester, $tracker) {
            $scan = ReceiptScan::find($this->scanId);
            $usage = $this->usageId ? AiUsage::find($this->usageId) : null;
            if (! $scan || $scan->isFinished()) {
                return;
            }

            $scan->forceFill(['status' => 'processing'])->save();

            // 1. OCR (layanan terpisah, bisa dimatikan).
            $text = $scan->image_path && Storage::disk('local')->exists($scan->image_path)
                ? $ocr->extract(Storage::disk('local')->path($scan->image_path))
                : null;

            if ($text === null) {
                $tracker->complete($usage, 'unavailable', $ai->name(), $ai->model(), microtime(true));
                $scan->forceFill(['status' => 'failed', 'error' => 'Teks struk tidak terbaca. Coba foto lebih terang dan lurus, atau isi manual.'])->save();

                return;
            }

            // 2. Model merapikan ke JSON; jika tidak tersedia/valid -> parser regex.
            $source = 'heuristic';
            $data = null;
            $started = microtime(true);

            if ($usage) {
                try {
                    $data = $ai->extractReceipt($text);
                    $source = 'ai';
                    $tracker->complete($usage, 'ok', $ai->name(), $ai->model(), $started);
                } catch (AiInvalidResponseException) {
                    $tracker->complete($usage, 'invalid', $ai->name(), $ai->model(), $started);
                } catch (AiUnavailableException) {
                    $tracker->complete($usage, 'unavailable', $ai->name(), $ai->model(), $started);
                }
            }

            $data ??= $heuristics->parse($text);
            $suggestion = $suggester->suggest($data['merchant'] ?? null, 'expense');

            $scan->forceFill([
                'status' => 'done',
                'ocr_text' => mb_substr($text, 0, 5000),
                'result' => $data + ['category_id' => $suggestion['category_id'] ?? null, 'source' => $source],
            ])->save();
        });
    }
}
