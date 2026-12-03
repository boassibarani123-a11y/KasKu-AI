<?php

namespace App\Http\Requests\Transactions;

/**
 * Transaksi yang dicatat offline (PWA) lalu dikirim saat online.
 */
class SyncOfflineTransactionRequest extends StoreTransactionRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['receipt_scan_id']);

        return $rules + ['client_ref' => ['required', 'uuid']];
    }
}
