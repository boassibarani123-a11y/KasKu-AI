<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\WalletTransfer;
use Illuminate\Support\Collection;

/**
 * Saldo per dompet di workspace aktif:
 * saldo awal + pemasukan - pengeluaran (transaksi bernama dompet sama) + transfer masuk - transfer keluar.
 * Nama dompet yang dipakai transaksi tapi belum didaftarkan tetap muncul (registered = false).
 */
class WalletBalances
{
    /**
     * @return Collection<int, array{name: string, wallet: ?Wallet, registered: bool, opening: int, net: int, transfer: int, balance: int, count: int}>
     */
    public function all(): Collection
    {
        $wallets = Wallet::orderBy('name')->get()->keyBy(fn (Wallet $w) => mb_strtolower($w->name));

        $net = Transaction::query()
            ->selectRaw("wallet, SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) as net, COUNT(*) as n")
            ->groupBy('wallet')
            ->get()
            ->groupBy(fn ($r) => mb_strtolower($r->wallet))
            ->map(fn ($rows) => ['name' => $rows->first()->wallet, 'net' => (int) $rows->sum('net'), 'count' => (int) $rows->sum('n')]);

        $in = WalletTransfer::query()->selectRaw('to_wallet_id as id, SUM(amount) as total')->groupBy('to_wallet_id')->pluck('total', 'id');
        $out = WalletTransfer::query()->selectRaw('from_wallet_id as id, SUM(amount) as total')->groupBy('from_wallet_id')->pluck('total', 'id');

        $keys = $wallets->keys()->merge($net->keys())->unique();

        return $keys->map(function (string $key) use ($wallets, $net, $in, $out) {
            $wallet = $wallets->get($key);
            $opening = $wallet?->opening_balance ?? 0;
            $txNet = $net->get($key)['net'] ?? 0;
            $transfer = $wallet ? (int) ($in[$wallet->id] ?? 0) - (int) ($out[$wallet->id] ?? 0) : 0;

            return [
                'name' => $wallet?->name ?? $net->get($key)['name'],
                'wallet' => $wallet,
                'registered' => $wallet !== null,
                'opening' => $opening,
                'net' => $txNet,
                'transfer' => $transfer,
                'balance' => $opening + $txNet + $transfer,
                'count' => $net->get($key)['count'] ?? 0,
            ];
        })->sortBy([['registered', 'desc'], ['balance', 'desc']])->values();
    }

    public function total(): int
    {
        return (int) $this->all()->sum('balance');
    }
}
