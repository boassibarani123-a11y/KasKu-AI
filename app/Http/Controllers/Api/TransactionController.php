<?php

namespace App\Http\Controllers\Api;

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

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = Transaction::create($request->validated() + [
            'user_id' => $request->user()->id,
            'source' => 'manual',
        ]);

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

    public function update(UpdateTransactionRequest $request, Transaction $transaction): TransactionResource
    {
        $transaction->update($request->validated());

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
