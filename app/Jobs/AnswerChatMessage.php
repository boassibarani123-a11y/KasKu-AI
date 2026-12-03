<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsInWorkspace;
use App\Models\AiMessage;
use App\Models\AiUsage;
use App\Services\Ai\AiContextBuilder;
use App\Services\Ai\AiInvalidResponseException;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\CategorySuggester;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Providers\JsonModelProvider;
use App\Services\Ai\TransactionDraftParser;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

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

    public function handle(AiProvider $ai, AiContextBuilder $context, AiUsageTracker $tracker, TransactionDraftParser $parser, CategorySuggester $suggester): void
    {
        $this->inWorkspace($this->workspaceId, function () use ($ai, $context, $tracker, $parser, $suggester) {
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

            // "catat makan 25rb": susun draf langsung tanpa model (cepat & tidak mengarang nominal).
            if ($question && $parser->looksLikeRecord((string) $question->content)) {
                $this->replyWithDraft($reply, (string) $question->content, $parser, $suggester);
                $tracker->complete($usage, 'ok', 'rule', 'draft', $started);

                return;
            }

            // Potongan jawaban disimpan berkala (status tetap "pending") supaya halaman bisa menampilkannya bertahap.
            $lastWrite = 0.0;
            $onPartial = function (string $partial) use ($reply, &$lastWrite) {
                if (microtime(true) - $lastWrite >= 0.4 && trim($partial) !== '') {
                    $reply->forceFill(['content' => $partial])->save();
                    $lastWrite = microtime(true);
                }
            };

            try {
                $result = $ai->chat($context->build(), $history, (string) $question?->content, $onPartial);
                if (($result['jenis'] ?? null) === 'catat') {
                    // Model hanya mengenali niatnya; nominal & isi draf tetap diambil parser dari kalimat user.
                    $this->replyWithDraft($reply, (string) $question?->content, $parser, $suggester);
                } else {
                    $reply->forceFill(['content' => $result['answer'], 'status' => 'done'])->save();
                }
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
     * Balas dengan DRAF transaksi. Tidak ada yang disimpan ke tabel transaksi: user membuka formulir
     * yang sudah terisi, memeriksa, lalu menekan Simpan sendiri.
     */
    private function replyWithDraft(AiMessage $reply, string $text, TransactionDraftParser $parser, CategorySuggester $suggester): void
    {
        $draft = $parser->parse($text);
        if ($draft === null) {
            $reply->forceFill([
                'content' => 'Berapa nominalnya? Tulis lengkap, misalnya: "catat makan siang 25rb" atau "catat gaji 4,5jt".',
                'status' => 'done',
            ])->save();

            return;
        }

        $category = $suggester->suggest($draft['note'], $draft['type']);
        $draft['category_id'] = $category['category_id'] ?? null;
        $draft['category_name'] = $category['name'] ?? null;

        $date = Carbon::parse($draft['transaction_date']);
        $when = $date->isToday() ? 'hari ini' : ($date->isYesterday() ? 'kemarin' : $date->translatedFormat('d M Y'));
        $summary = ($draft['type'] === 'income' ? 'Pemasukan ' : 'Pengeluaran ').rupiah($draft['amount'])
            .' untuk "'.$draft['note'].'"'
            .($draft['category_name'] ? ' (kategori '.$draft['category_name'].')' : '')
            .($draft['wallet'] ? ' via '.$draft['wallet'] : '')
            .', '.$when.'.';

        $reply->forceFill([
            'content' => "Draf siap: {$summary} Belum tersimpan. Buka formulir, periksa, lalu tekan Simpan.",
            'status' => 'done',
            'meta' => ['draft' => $draft],
        ])->save();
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
