<?php

namespace App\Actions;

use App\Models\ReceiptScan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ai\TransactionCategorizer;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Simpan/ubah transaksi (dipakai web & API) + kategorisasi bertingkat.
 */
class SaveTransaction
{
    public function __construct(private TransactionCategorizer $categorizer) {}

    public function create(User $user, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $data) {
            $scan = isset($data['receipt_scan_id']) ? ReceiptScan::find($data['receipt_scan_id']) : null;
            $chosen = ! empty($data['category_id']);

            $transaction = Transaction::create(Arr::except($data, ['receipt_scan_id']) + [
                'user_id' => $user->id,
                'source' => $scan ? 'scan' : 'manual',
                'categorized_by' => $chosen ? 'user' : null,
            ]);

            if ($scan) {
                // Foto struk tidak disimpan lebih lama dari perlu.
                if ($scan->image_path) {
                    Storage::disk('local')->delete($scan->image_path);
                }
                $scan->forceFill(['transaction_id' => $transaction->id, 'image_path' => null])->save();
            }

            $this->categorizer->afterSave($transaction, $user, $chosen);

            return $transaction;
        });
    }

    public function update(Transaction $transaction, User $user, array $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $user, $data) {
            $data = Arr::except($data, ['receipt_scan_id']);
            $chosen = array_key_exists('category_id', $data)
                && ! empty($data['category_id'])
                && (int) $data['category_id'] !== (int) $transaction->category_id;

            if (array_key_exists('category_id', $data) && empty($data['category_id'])) {
                $data['categorized_by'] = null;
            }

            $transaction->update($data);
            $this->categorizer->afterSave($transaction, $user, $chosen);

            return $transaction;
        });
    }
}
