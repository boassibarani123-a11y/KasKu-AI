<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsInWorkspace;
use App\Models\AiMessage;
use App\Models\AiUsage;
use App\Services\Ai\AiContextBuilder;
use App\Services\Ai\AiInvalidResponseException;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\Contracts\AiProvider;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AnswerChatMessage implements ShouldQueue
{
    use Queueable, RunsInWorkspace;

    public int $tries = 1;

    public int $timeout = 90;

    public function __construct(public int $assistantMessageId, public int $workspaceId, public ?int $usageId = null) {}

    public function handle(AiProvider $ai, AiContextBuilder $context, AiUsageTracker $tracker): void
    {
        $this->inWorkspace($this->workspaceId, function () use ($ai, $context, $tracker) {
            $reply = AiMessage::find($this->assistantMessageId);
            $usage = $this->usageId ? AiUsage::find($this->usageId) : null;
            if (! $reply || $reply->status !== 'pending') {
                return;
            }

            // Riwayat hanya dari workspace ini (global scope), 6 pesan terakhir sebelum balasan ini.
            $history = AiMessage::where('id', '<', $reply->id)->where('status', 'done')
                ->latest('id')->limit(7)->get()->reverse()->values();
            $question = $history->last();
            $history = $history->slice(0, -1)
                ->map(fn (AiMessage $m) => ['role' => $m->role, 'content' => mb_substr((string) $m->content, 0, 600)])
                ->values()->all();

            $started = microtime(true);

            try {
                $answer = $ai->chat($context->build(), $history, (string) $question?->content)['answer'];
                $reply->forceFill(['content' => $answer, 'status' => 'done'])->save();
                $tracker->complete($usage, 'ok', $ai->name(), $ai->model(), $started);
            } catch (AiInvalidResponseException|AiUnavailableException $e) {
                $reply->forceFill([
                    'content' => 'Maaf, asisten AI sedang tidak tersedia. Coba lagi nanti; semua fitur pencatatan tetap bisa dipakai.',
                    'status' => 'failed',
                ])->save();
                $tracker->complete($usage, $e instanceof AiInvalidResponseException ? 'invalid' : 'unavailable', $ai->name(), $ai->model(), $started);
            }
        });
    }
}
