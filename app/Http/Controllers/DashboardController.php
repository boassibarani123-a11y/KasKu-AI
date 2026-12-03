<?php

namespace App\Http\Controllers;

use App\Services\BudgetSummary;
use App\Services\DashboardSummary;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardSummary $dashboard, BudgetSummary $budgets): View
    {
        $month = now()->startOfMonth();

        return view('dashboard', [
            'month' => $month,
            'data' => $dashboard->build($month),
            'budgetAlerts' => $budgets->forMonth($month)['items']->where('status', '!=', 'safe')->take(2),
        ]);
    }
}
