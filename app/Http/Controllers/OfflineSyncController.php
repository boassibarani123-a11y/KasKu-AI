<?php

namespace App\Http\Controllers;

use App\Actions\SaveTransaction;
use App\Http\Requests\Transactions\SyncOfflineTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

class OfflineSyncController extends Controller
{
    /**
     * Idempotent: client_ref yang sama (per workspace) selalu mengembalikan transaksi yang sudah ada.
     */
    public function __invoke(SyncOfflineTransactionRequest $request, SaveTransaction $save): JsonResponse
    {
        $data = $request->validated();

        if ($existing = Transaction::where('client_ref', $data['client_ref'])->first()) {
            return (new TransactionResource($existing->load('category')))->response()->setStatusCode(200);
        }

        try {
            $transaction = $save->create($request->user(), $data);
        } catch (UniqueConstraintViolationException) {
            // Dua permintaan sinkron bersamaan untuk item yang sama.
            $transaction = Transaction::where('client_ref', $data['client_ref'])->firstOrFail();

            return (new TransactionResource($transaction->load('category')))->response()->setStatusCode(200);
        }

        return (new TransactionResource($transaction->fresh('category')))->response()->setStatusCode(201);
    }
}
