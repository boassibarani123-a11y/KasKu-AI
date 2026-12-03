<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Carbon;

/**
 * Laporan bulanan workspace aktif (global scope membatasi otomatis).
 */
class MonthlyReport
{
    public function build(Carbon $month): array
    {
        $month = $month->copy()->startOfMonth();
        $current = $this->totals($month);
        $previous = $this->totals($month->copy()->subMonthNoOverflow());

        // Arus kas 4 bulan terakhir (termasuk bulan terpilih).
        $cashflow = collect(range(3, 0))->map(function ($back) use ($month) {
            $m = $month->copy()->subMonthsNoOverflow($back);
            $t = $this->totals($m);

            return ['label' => $m->translatedFormat('M'), 'month' => $m->format('Y-m'), 'income' => $t['income'], 'expense' => $t['expense']];
        });
        $peak = max(1, $cashflow->max(fn ($c) => max($c['income'], $c['expense'])));

        $categories = Transaction::query()
            ->with('category')
            ->whereBetween('transaction_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->selectRaw('type, category_id, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('type', 'category_id')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'type' => $row->type,
                'name' => $row->category?->name ?? 'Tanpa kategori',
                'icon' => $row->category?->icon ?? 'label',
                'color' => $row->category?->color ?? '#64748B',
                'total' => (int) $row->total,
                'count' => (int) $row->count,
            ]);

        $expenseCategories = $categories->where('type', 'expense')->values()->map(fn ($c) => $c + [
            'percent' => $current['expense'] > 0 ? round($c['total'] / $current['expense'] * 100, 1) : 0,
        ]);

        $net = $current['income'] - $current['expense'];

        return [
            'month' => $month,
            'income' => $current['income'],
            'expense' => $current['expense'],
            'count' => $current['count'],
            'net' => $net,
            'saving_rate' => $current['income'] > 0 ? round($net / $current['income'] * 100, 1) : null,
            'expense_change' => $previous['expense'] > 0 ? (int) round(($current['expense'] - $previous['expense']) / $previous['expense'] * 100) : null,
            'cashflow' => $cashflow->map(fn ($c) => $c + [
                'income_pct' => round($c['income'] / $peak * 100, 1),
                'expense_pct' => round($c['expense'] / $peak * 100, 1),
            ]),
            'expense_categories' => $expenseCategories,
            'income_categories' => $categories->where('type', 'income')->values(),
        ];
    }

    private function totals(Carbon $month): array
    {
        $row = Transaction::query()
            ->whereBetween('transaction_date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense")
            ->selectRaw('COUNT(*) as count')
            ->first();

        return ['income' => (int) $row->income, 'expense' => (int) $row->expense, 'count' => (int) $row->count];
    }
}
