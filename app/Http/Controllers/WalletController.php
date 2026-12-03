<?php

namespace App\Http\Controllers;

use App\Http\Requests\Wallets\StoreTransferRequest;
use App\Http\Requests\Wallets\StoreWalletRequest;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\WalletTransfer;
use App\Services\WalletBalances;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request, WalletBalances $balances): View
    {
        $this->authorize('viewAny', Wallet::class);
        $items = $balances->all();

        return view('wallets.index', [
            'items' => $items,
            'total' => (int) $items->sum('balance'),
            'wallets' => Wallet::orderBy('name')->get(),
            'transfers' => WalletTransfer::with(['from', 'to'])->latest('transfer_date')->latest('id')->limit(10)->get(),
            'prefill' => $request->query('name'),
        ]);
    }

    public function store(StoreWalletRequest $request): RedirectResponse
    {
        Wallet::create($request->validated());

        return redirect()->route('wallets.index')->with('success', 'Dompet ditambahkan.');
    }

    public function update(StoreWalletRequest $request, Wallet $wallet): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($wallet, $data) {
            // Ganti nama: transaksi & transaksi berulang yang memakai nama lama ikut diperbarui.
            if ($data['name'] !== $wallet->name) {
                Transaction::where('wallet', $wallet->name)->update(['wallet' => $data['name']]);
                RecurringTransaction::where('wallet', $wallet->name)->update(['wallet' => $data['name']]);
            }
            $wallet->update($data);
        });

        return redirect()->route('wallets.index')->with('success', 'Dompet diperbarui.');
    }

    public function destroy(Wallet $wallet): RedirectResponse
    {
        $this->authorize('delete', $wallet);

        $used = Transaction::where('wallet', $wallet->name)->exists()
            || WalletTransfer::where('from_wallet_id', $wallet->id)->orWhere('to_wallet_id', $wallet->id)->exists();

        if ($used) {
            return back()->with('error', 'Dompet ini masih dipakai transaksi atau transfer, jadi tidak bisa dihapus. Ganti namanya saja jika perlu.');
        }

        $wallet->delete();

        return redirect()->route('wallets.index')->with('success', 'Dompet dihapus.');
    }

    public function transfer(StoreTransferRequest $request): RedirectResponse
    {
        WalletTransfer::create($request->validated() + ['user_id' => $request->user()->id]);

        return redirect()->route('wallets.index')->with('success', 'Transfer antar-dompet dicatat.');
    }

    public function destroyTransfer(WalletTransfer $transfer): RedirectResponse
    {
        $this->authorize('delete', $transfer);
        $transfer->delete();

        return redirect()->route('wallets.index')->with('success', 'Transfer dihapus.');
    }
}
