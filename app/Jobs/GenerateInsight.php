<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsInWorkspace;
use App\Models\AiInsight;
use App\Models\AiUsage;
use App\Services\Ai\AiContextBuilder;
use App\Services\Ai\AiInvalidResponseException;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\InsightFallback;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateInsight implements ShouldQueue
{
    use Queueable, RunsInWorkspace;

    public int $tries = 1;

    public int $timeout = 240; // 2 percobaan model x AI_TIMEOUT, di bawah retry_after queue

    public function __construct(public int $workspaceId, public ?int $usageId = null) {}

    public function handle(AiProvider $ai, AiContextBuilder $context, InsightFallback $fallback, AiUsageTracker $tracker): void
    {
        $this->inWorkspace($this->workspaceId, function () use ($ai, $context, $fallback, $tracker) {
            $usage = $this->usageId ? AiUsage::find($this->usageId) : null;
            $ctx = $context->build();
            $started = microtime(true);

            try {
                $content = $ai->summarize($ctx);
                $source = 'ai';
                $tracker->complete($usage, 'ok', $ai->name(), $ai->model(), $started);
            } catch (AiInvalidResponseException|AiUnavailableException $e) {
                $content = $fallback->make($ctx);
                $source = 'rule';
                $tracker->complete($usage, $e instanceof AiInvalidResponseException ? 'invalid' : 'unavailable', $ai->name(), $ai->model(), $started);
            }

            AiInsight::create([
                'month' => now()->startOfMonth()->toDateString(),
                'content' => $content,
                'source' => $source,
            ]);
        });
    }
}
