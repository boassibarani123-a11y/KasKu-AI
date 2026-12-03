<?php

namespace App\Services\Ai;

use App\Jobs\CategorizeTransaction;
use App\Models\Transaction;
use App\Models\User;

/**
 * Dipanggil setelah transaksi dibuat/diubah (web & API).
 */
class TransactionCategorizer
{
    public function __construct(
        private CategorySuggester $suggester,
        private AiUsageTracker $usage,
        private AiStatus $status,
    ) {}

    public function afterSave(Transaction $transaction, User $user, bool $categoryChosenByUser): void
    {
        if ($categoryChosenByUser && $transaction->category_id) {
            // Pilihan user = koreksi yang dipelajari workspace.
            $this->suggester->recordCorrection($transaction->note, $transaction->type, $transaction->category_id);
            if ($transaction->categorized_by !== 'user') {
                $transaction->forceFill(['categorized_by' => 'user'])->saveQuietly();
            }

            return;
        }

        if ($transaction->category_id || blank($transaction->note)) {
            return;
        }

        // Tingkat 1–2: aturan, koreksi, cache (tanpa model, gratis).
        if ($suggestion = $this->suggester->suggest($transaction->note, $transaction->type)) {
            $transaction->forceFill([
                'category_id' => $suggestion['category_id'],
                'categorized_by' => 'rule',
            ])->saveQuietly();

            return;
        }

        // Tingkat 3: model lewat queue, hanya jika AI aktif dan kuota tersedia.
        if (! $this->status->enabled()) {
            return;
        }

        try {
            $usage = $this->usage->reserve($user, 'categorize');
        } catch (AiQuotaExceededException) {
            return; // kuota habis: biarkan tanpa kategori, user bisa memilih manual
        }

        CategorizeTransaction::dispatch($transaction->id, $transaction->workspace_id, $usage->id)->afterCommit();
    }
}
