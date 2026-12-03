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
use App\Services\Ai\Providers\JsonModelProvider;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AnswerChatMessage implements ShouldQueue
{
    use Queueable, RunsInWorkspace;

    public int $tries = 1;

    public int $timeout = 240; // 2 percobaan model x AI_TIMEOUT, di bawah retry_after queue

    private const HELP = '/^(kamu|km|lu|anda|asisten)?\s*(bisa|bs|dapat) (apa|ngapain)( aja| saja)?|'
        .'(apa|apa aja|apa saja) (yang|yg) (bisa|bs|dapat) (kamu|km|anda|kau|dilakukan)|fitur(mu| kamu| asisten)|'
        .'cara (pakai|pake|menggunakan) (asisten|kamu)|^(help|bantuan|menu)[\s!?.]*$/iu';

    private const GREETING = '/^(h+a+l+o+|h+a+i+|h+e+l+o+|hi+|hey+|p+|pagi|siang|sore|malam|selamat (pagi|siang|sore|malam)|assalamu.?alaikum|'
        .'terima ?kasih|makasih|thanks?( you)?|thx|oke?|ok(e|ay)?|sip)( (kak|min|bang|ya|yaa|banyak|kaskui?( ai)?))?[\s!.?]*$/iu';

    public function __construct(public int $assistantMessageId, public int $workspaceId, public ?int $usageId = null) {}

    public function handle(AiProvider $ai, AiContextBuilder $context, AiUsageTracker $tracker): void
    {
        $this->inWorkspace($this->workspaceId, function () use ($ai, $context, $tracker) {
            $reply = AiMessage::find($this->assistantMessageId);
            $usage = $this->usageId ? AiUsage::find($this->usageId) : null;
            if (! $reply || $reply->status !== 'pending') {
                return;
            }

            // Pertanyaan = pesan user tepat sebelum balasan ini (global scope: hanya workspace ini).
            $question = AiMessage::where('id', '<', $reply->id)->where('role', 'user')->latest('id')->first();
            $history = $this->history($question?->id ?? $reply->id);

            $started = microtime(true);

            // Sapaan sederhana dijawab langsung tanpa memanggil model.
            if ($question && preg_match(self::GREETING, trim((string) $question->content))) {
                $reply->forceFill(['content' => JsonModelProvider::GREETING_REPLY, 'status' => 'done'])->save();
                $tracker->complete($usage, 'ok', 'rule', 'greeting', $started);

                return;
            }

            if ($question && preg_match(self::HELP, trim((string) $question->content))) {
                $reply->forceFill(['content' => JsonModelProvider::HELP_REPLY, 'status' => 'done'])->save();
                $tracker->complete($usage, 'ok', 'rule', 'help', $started);

                return;
            }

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

    /**
     * Riwayat berupa pasangan tanya-jawab yang lengkap saja (maks 2 pasangan terakhir). Pertanyaan yang
     * balasannya gagal dibuang, supaya model tidak menjawab pertanyaan lama alih-alih pertanyaan baru.
     *
     * @return list<array{role: string, content: string}>
     */
    private function history(int $beforeId): array
    {
        $messages = AiMessage::where('id', '<', $beforeId)->latest('id')->limit(12)->get()->reverse()->values();
        $pairs = [];

        foreach ($messages as $i => $message) {
            $next = $messages[$i + 1] ?? null;

            if ($message->role === 'user' && $next?->role === 'assistant' && $next->status === 'done') {
                $pairs[] = [
                    ['role' => 'user', 'content' => mb_substr((string) $message->content, 0, 300)],
                    ['role' => 'assistant', 'content' => mb_substr((string) $next->content, 0, 600)],
                ];
            }
        }

        return array_merge(...array_slice($pairs, -2));
    }
}
