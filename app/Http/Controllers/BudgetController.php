<?php

namespace App\Http\Controllers;

use App\Http\Requests\Budgets\StoreBudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Services\BudgetSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request, BudgetSummary $summary): View
    {
        $this->authorize('viewAny', Budget::class);

        $month = $this->parseMonth($request->query('month'));

        return view('budgets.index', [
            'month' => $month,
            'summary' => $summary->forMonth($month),
            'categories' => Category::where('type', 'expense')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreBudgetRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $month = Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth();

        // Upsert: satu anggaran per kategori per bulan.
        $budget = $this->findFor((int) $data['category_id'], $month)
            ?? new Budget(['category_id' => $data['category_id'], 'month' => $month->toDateString()]);
        $budget->amount = $data['amount'];
        $budget->save();

        return redirect()->route('budgets.index', ['month' => $data['month']])
            ->with('success', 'Anggaran disimpan.');
    }

    public function copyPrevious(Request $request): RedirectResponse
    {
        $this->authorize('create', Budget::class);

        $month = $this->parseMonth($request->input('month'));
        $previous = Budget::whereDate('month', $month->copy()->subMonthNoOverflow()->toDateString())->get();

        foreach ($previous as $old) {
            if (! $this->findFor($old->category_id, $month)) {
                Budget::create(['category_id' => $old->category_id, 'month' => $month->toDateString(), 'amount' => $old->amount]);
            }
        }

        return redirect()->route('budgets.index', ['month' => $month->format('Y-m')])
            ->with('success', $previous->isEmpty() ? 'Bulan lalu belum punya anggaran.' : 'Anggaran bulan lalu disalin.');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        $this->authorize('delete', $budget);
        $month = $budget->month->format('Y-m');
        $budget->delete();

        return redirect()->route('budgets.index', ['month' => $month])->with('success', 'Anggaran dihapus.');
    }

    private function findFor(int $categoryId, Carbon $month): ?Budget
    {
        return Budget::where('category_id', $categoryId)->whereDate('month', $month->toDateString())->first();
    }

    private function parseMonth(?string $value): Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfDay();
        }

        return now()->startOfMonth()->startOfDay();
    }
}
