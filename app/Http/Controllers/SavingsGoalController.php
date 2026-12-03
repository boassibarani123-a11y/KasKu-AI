<?php

namespace App\Http\Controllers;

use App\Http\Requests\Goals\StoreDepositRequest;
use App\Http\Requests\Goals\StoreGoalRequest;
use App\Models\SavingsGoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SavingsGoalController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', SavingsGoal::class);

        $goals = SavingsGoal::withSum('deposits', 'amount')
            ->with(['deposits' => fn ($q) => $q->latest('deposited_on')->latest('id')->limit(3)])
            ->orderByRaw('achieved_at IS NOT NULL')->orderBy('deadline')->orderBy('id')
            ->get();

        return view('goals.index', [
            'goals' => $goals,
            'totalSaved' => (int) $goals->sum(fn ($g) => $g->savedAmount()),
            'totalTarget' => (int) $goals->sum('target_amount'),
        ]);
    }

    public function store(StoreGoalRequest $request): RedirectResponse
    {
        SavingsGoal::create($request->validated());

        return redirect()->route('goals.index')->with('success', 'Target tabungan dibuat. Semangat menabung!');
    }

    public function update(StoreGoalRequest $request, SavingsGoal $goal): RedirectResponse
    {
        $this->authorize('update', $goal);
        $goal->update($request->validated());
        $this->syncAchieved($goal);

        return redirect()->route('goals.index')->with('success', 'Target tabungan diperbarui.');
    }

    public function deposit(StoreDepositRequest $request, SavingsGoal $goal): RedirectResponse
    {
        $data = $request->validated();
        $wasAchieved = $goal->achieved_at !== null;

        DB::transaction(function () use ($goal, $data, $request) {
            $goal->deposits()->create([
                'user_id' => $request->user()->id,
                'amount' => $data['direction'] === 'out' ? -$data['amount'] : $data['amount'],
                'deposited_on' => now()->toDateString(),
                'note' => $data['note'] ?? null,
            ]);
            $this->syncAchieved($goal);
        });

        $message = ! $wasAchieved && $goal->achieved_at
            ? "Selamat! Target \"{$goal->name}\" tercapai 🎉"
            : ($data['direction'] === 'out' ? 'Penarikan dicatat.' : 'Setoran dicatat.');

        return redirect()->route('goals.index')->with('success', $message);
    }

    public function destroy(SavingsGoal $goal): RedirectResponse
    {
        $this->authorize('delete', $goal);
        $goal->delete();

        return redirect()->route('goals.index')->with('success', 'Target tabungan dihapus.');
    }

    private function syncAchieved(SavingsGoal $goal): void
    {
        $saved = (int) $goal->deposits()->sum('amount');
        $goal->forceFill(['achieved_at' => $saved >= $goal->target_amount ? ($goal->achieved_at ?? now()) : null])->save();
    }
}
