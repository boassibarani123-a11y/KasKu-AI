<?php

namespace App\Services\Ai;

use App\Models\Transaction;
use App\Services\BudgetSummary;
use Illuminate\Support\Carbon;

/**
 * Menyusun ringkasan AGREGAT workspace aktif untuk model: hanya angka per kategori/periode.
 * Tidak memuat catatan transaksi, nama dompet, nama/email user, atau nomor rekening.
 */
class AiContextBuilder
{
    public function __construct(private BudgetSummary $budgets) {}

    public function build(?Carbon $month = null): array
    {
        $month = ($month ?? now())->copy()->startOfMonth();
        $prev = $month->copy()->subMonthNoOverflow();
        $today = now();

        $current = $this->byCategory($month, $month->copy()->endOfMonth());
        $previous = $this->byCategory($prev, $prev->copy()->endOfMonth());

        $categories = collect($current['expense_by_category'])->map(function ($total, $name) use ($previous) {
            $before = $previous['expense_by_category'][$name] ?? 0;

            return [
                'kategori' => $name,
                'bulan_ini' => $total,
                'bulan_lalu' => $before,
                'perubahan_persen' => $before > 0 ? (int) round(($total - $before) / $before * 100) : null,
            ];
        })->sortByDesc('bulan_ini')->take(8)->values()->all();

        $last7 = $this->expenseBetween($today->copy()->subDays(6)->startOfDay(), $today);
        $prev7 = $this->expenseBetween($today->copy()->subDays(13)->startOfDay(), $today->copy()->subDays(7)->endOfDay());

        $budget = $this->budgets->forMonth($month);

        return [
            'mata_uang' => 'IDR',
            'bulan' => $month->translatedFormat('F Y'),
            'hari_ke' => min($today->day, $month->daysInMonth),
            'jumlah_hari_bulan' => $month->daysInMonth,
            'bulan_ini' => ['pemasukan' => $current['income'], 'pengeluaran' => $current['expense'], 'jumlah_transaksi' => $current['count']],
            'bulan_lalu' => ['pemasukan' => $previous['income'], 'pengeluaran' => $previous['expense']],
            'pengeluaran_7_hari_terakhir' => $last7,
            'pengeluaran_7_hari_sebelumnya' => $prev7,
            'pengeluaran_per_kategori' => $categories,
            'anggaran' => $budget['items']->map(fn ($i) => [
                'kategori' => $i['budget']->category->name,
                'batas' => $i['budget']->amount,
                'terpakai' => $i['spent'],
                'persen' => $i['percent'],
            ])->values()->all(),
        ];
    }

    private function byCategory(Carbon $from, Carbon $to): array
    {
        $rows = Transaction::query()
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->whereBetween('transactions.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("transactions.type, COALESCE(categories.name, 'Tanpa kategori') as cat, SUM(transactions.amount) as total, COUNT(*) as n")
            ->groupBy('transactions.type', 'cat')
            ->get();

        return [
            'income' => (int) $rows->where('type', 'income')->sum('total'),
            'expense' => (int) $rows->where('type', 'expense')->sum('total'),
            'count' => (int) $rows->sum('n'),
            'expense_by_category' => $rows->where('type', 'expense')->mapWithKeys(fn ($r) => [$r->cat => (int) $r->total])->all(),
        ];
    }

    private function expenseBetween(Carbon $from, Carbon $to): int
    {
        return (int) Transaction::where('type', 'expense')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
    }
}
