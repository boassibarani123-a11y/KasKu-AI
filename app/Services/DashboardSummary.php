<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Carbon;

/**
 * Agregat beranda untuk workspace aktif (global scope membatasi otomatis).
 */
class DashboardSummary
{
    public function build(Carbon $month): array
    {
        $start = $month->copy()->startOfMonth()->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();

        $totals = Transaction::query()
            ->selectRaw("SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense")
            ->first();

        $monthTotals = Transaction::query()
            ->whereBetween('transaction_date', [$start, $end])
            ->selectRaw("SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense")
            ->first();

        $byCategory = Transaction::query()
            ->with('category')
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$start, $end])
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->get();

        return [
            'balance' => (int) $totals->income - (int) $totals->expense,
            'month_income' => (int) $monthTotals->income,
            'month_expense' => (int) $monthTotals->expense,
            'wallets' => Transaction::query()->select('wallet')->groupBy('wallet')
                ->orderByRaw('COUNT(*) DESC')->limit(3)->pluck('wallet'),
            'segments' => $this->segments($byCategory, (int) $monthTotals->expense),
            'recent' => Transaction::with('category')->latestFirst()->limit(5)->get(),
        ];
    }

    /**
     * Donut: 4 kategori teratas + "Lainnya". Offset dalam persen (pathLength=100).
     */
    private function segments($rows, int $total): array
    {
        if ($total <= 0) {
            return [];
        }

        $top = $rows->take(4);
        $rest = (int) $rows->slice(4)->sum('total');

        $items = $top->map(fn ($r) => [
            'name' => $r->category?->name ?? 'Tanpa kategori',
            'color' => $r->category?->color ?? '#565C6E',
            'total' => (int) $r->total,
        ])->values()->all();

        if ($rest > 0) {
            $items[] = ['name' => 'Lainnya', 'color' => '#565C6E', 'total' => $rest];
        }

        $offset = 0.0;
        foreach ($items as &$item) {
            $item['percent'] = round($item['total'] / $total * 100, 1);
            $item['offset'] = -$offset;
            $offset += $item['percent'];
        }

        return $items;
    }
}
