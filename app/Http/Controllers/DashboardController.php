<?php

namespace App\Http\Controllers;

use App\Models\AiInsight;
use App\Services\Ai\AiContextBuilder;
use App\Services\Ai\AiStatus;
use App\Services\Ai\InsightFallback;
use App\Services\BudgetSummary;
use App\Services\DashboardSummary;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardSummary $dashboard, BudgetSummary $budgets, AiContextBuilder $context, InsightFallback $fallback, AiStatus $ai): View
    {
        $month = now()->startOfMonth();

        // Insight AI terbaru bulan ini; jika belum ada, ringkasan berbasis aturan (tanpa memanggil model).
        $insight = AiInsight::whereDate('month', $month)->latest('id')->first();

        return view('dashboard', [
            'month' => $month,
            'data' => $dashboard->build($month),
            'budgetAlerts' => $budgets->forMonth($month)['items']->where('status', '!=', 'safe')->take(2),
            'insight' => $insight
                ? ['content' => $insight->content, 'source' => $insight->source, 'at' => $insight->created_at]
                : ['content' => $fallback->make($context->build($month)), 'source' => 'rule', 'at' => null],
            'aiEnabled' => $ai->enabled(),
        ]);
    }
}
