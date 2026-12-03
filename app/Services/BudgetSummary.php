<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menghitung progres anggaran per kategori untuk satu bulan (workspace aktif).
 */
class BudgetSummary
{
    /**
     * @return array{items: Collection, total_budget: int, total_spent: int, percent: int}
     */
    public function forMonth(Carbon $month): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $spent = Transaction::query()
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->whereNotNull('category_id')
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $items = Budget::with('category')
            ->whereDate('month', $start->toDateString())
            ->get()
            ->map(function (Budget $budget) use ($spent) {
                $used = (int) ($spent[$budget->category_id] ?? 0);
                $percent = $budget->amount > 0 ? (int) round($used / $budget->amount * 100) : 0;

                return [
                    'budget' => $budget,
                    'spent' => $used,
                    'remaining' => $budget->amount - $used,
                    'percent' => $percent,
                    'status' => $percent >= 100 ? 'over' : ($percent >= 80 ? 'warning' : 'safe'),
                ];
            })
            ->sortByDesc('percent')
            ->values();

        $totalBudget = (int) $items->sum(fn ($i) => $i['budget']->amount);
        $totalSpent = (int) $items->sum('spent');

        return [
            'items' => $items,
            'total_budget' => $totalBudget,
            'total_spent' => $totalSpent,
            'percent' => $totalBudget > 0 ? (int) round($totalSpent / $totalBudget * 100) : 0,
        ];
    }
}
