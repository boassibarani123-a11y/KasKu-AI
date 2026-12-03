<?php

namespace App\Http\Controllers\Api;

use App\Actions\SaveTransaction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\FilterTransactionRequest;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * API JSON transaksi. Global scope workspace membuat data workspace lain
 * tidak pernah ditemukan (route model binding -> 404).
 */
class TransactionController extends Controller
{
    public function index(FilterTransactionRequest $request): AnonymousResourceCollection
    {
        $transactions = Transaction::query()
            ->with('category')
            ->filter($request->filters())
            ->latestFirst()
            ->paginate((int) ($request->validated('per_page') ?? 15))
            ->withQueryString();

        return TransactionResource::collection($transactions);
    }

    public function store(StoreTransactionRequest $request, SaveTransaction $save): JsonResponse
    {
        $transaction = $save->create($request->user(), $request->validated());

        return (new TransactionResource($transaction->load('category')))
            ->additional(['message' => 'Transaksi berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Transaction $transaction): TransactionResource
    {
        $this->authorize('view', $transaction);

        return new TransactionResource($transaction->load('category'));
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction, SaveTransaction $save): TransactionResource
    {
        $save->update($transaction, $request->user(), $request->validated());

        return (new TransactionResource($transaction->fresh()->load('category')))
            ->additional(['message' => 'Transaksi berhasil diperbarui.']);
    }

    public function destroy(Transaction $transaction): JsonResponse
    {
        $this->authorize('delete', $transaction);

        $transaction->delete();

        return response()->json(['message' => 'Transaksi berhasil dihapus.']);
    }
}
