<?php

namespace App\Http\Controllers;

use App\Actions\SaveTransaction;
use App\Http\Requests\Transactions\FilterTransactionRequest;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(FilterTransactionRequest $request): View
    {
        $filters = $request->filters();

        $transactions = Transaction::query()
            ->with('category')
            ->filter($filters)
            ->latestFirst()
            ->paginate(15)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'groups' => $transactions->getCollection()->groupBy(fn (Transaction $t) => $t->transaction_date->toDateString()),
            'categories' => Category::orderBy('type')->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Transaction::class);

        return view('transactions.form', [
            'transaction' => new Transaction([
                'type' => request('type') === 'income' ? 'income' : 'expense',
                'transaction_date' => now(),
            ]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(StoreTransactionRequest $request, SaveTransaction $save): RedirectResponse
    {
        $save->create($request->user(), $request->validated());

        return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil dicatat.');
    }

    public function edit(Transaction $transaction): View
    {
        $this->authorize('update', $transaction);

        return view('transactions.form', [
            'transaction' => $transaction,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction, SaveTransaction $save): RedirectResponse
    {
        $save->update($transaction, $request->user(), $request->validated());

        return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        $transaction->delete();

        return back()->with('success', 'Transaksi dihapus.');
    }
}
