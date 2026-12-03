<?php

namespace App\Http\Controllers;

use App\Http\Requests\Recurring\StoreRecurringRequest;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Wallet;
use App\Services\RecurringRunner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class RecurringTransactionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', RecurringTransaction::class);

        return view('recurring.index', [
            'items' => RecurringTransaction::with('category')->orderByDesc('active')->orderBy('next_run_on')->get(),
            'categories' => Category::orderBy('type')->orderBy('name')->get()->groupBy('type'),
            'wallets' => Wallet::suggestions(),
        ]);
    }

    public function store(StoreRecurringRequest $request, RecurringRunner $runner): RedirectResponse
    {
        $data = $request->validated();
        $item = new RecurringTransaction(Arr::except($data, ['start_date']) + ['user_id' => $request->user()->id]);
        $item->next_run_on = $item->firstOccurrenceFrom(Carbon::parse($data['start_date']));
        $item->save();

        // Jadwal yang sudah lewat/hari ini langsung dicatat.
        $created = $runner->run($item);

        return redirect()->route('recurring.index')->with('success', $created > 0
            ? "Transaksi rutin disimpan dan {$created} transaksi yang sudah jatuh tempo langsung dicatat."
            : 'Transaksi rutin disimpan. Akan dicatat otomatis '.$item->next_run_on->translatedFormat('d F Y').'.');
    }

    public function toggle(RecurringTransaction $recurring): RedirectResponse
    {
        $this->authorize('update', $recurring);

        $recurring->active = ! $recurring->active;
        // Saat diaktifkan lagi, jadwal yang terlewat selama nonaktif tidak dikejar.
        if ($recurring->active && $recurring->next_run_on->lt(today())) {
            $recurring->next_run_on = $recurring->firstOccurrenceFrom(today());
        }
        $recurring->save();

        return back()->with('success', $recurring->active ? 'Transaksi rutin diaktifkan.' : 'Transaksi rutin dijeda.');
    }

    public function destroy(RecurringTransaction $recurring): RedirectResponse
    {
        $this->authorize('delete', $recurring);
        $recurring->delete();

        return redirect()->route('recurring.index')->with('success', 'Transaksi rutin dihapus. Transaksi yang sudah tercatat tetap ada.');
    }
}
