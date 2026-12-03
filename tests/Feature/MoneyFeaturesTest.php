<?php

use App\Models\Category;
use App\Models\GoalDeposit;
use App\Models\RecurringTransaction;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransfer;
use App\Services\RecurringRunner;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Carbon;

function moneyCat(User $user, string $name, string $type = 'expense'): Category
{
    return Category::withoutGlobalScopes()->where('workspace_id', $user->current_workspace_id)
        ->where('type', $type)->where('name', $name)->firstOrFail();
}

function asWorkspace(User $user, Closure $fn): mixed
{
    return app(CurrentWorkspace::class)->runAs($user->current_workspace_id, $fn);
}

/* ---------- Dompet & transfer ---------- */

test('saldo dompet = saldo awal + pemasukan - pengeluaran + transfer', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/wallets', ['name' => 'BCA', 'icon' => 'account_balance', 'opening_balance' => '1.000.000'])->assertRedirect();
    $this->post('/wallets', ['name' => 'Tunai', 'icon' => 'payments', 'opening_balance' => '50.000'])->assertRedirect();
    Transaction::factory()->forUser($user)->create(['type' => 'income', 'amount' => 500000, 'wallet' => 'BCA']);
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'amount' => 30000, 'wallet' => 'Tunai']);
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'amount' => 20000, 'wallet' => 'GoPay']); // belum terdaftar

    [$bca, $cash] = asWorkspace($user, fn () => [Wallet::where('name', 'BCA')->first(), Wallet::where('name', 'Tunai')->first()]);
    $this->post('/wallets/transfers', ['from_wallet_id' => $bca->id, 'to_wallet_id' => $cash->id, 'amount' => '200.000', 'transfer_date' => now()->toDateString()])
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->get('/wallets')->assertOk()
        ->assertSee('Rp 1.300.000')   // BCA: 1.000.000 + 500.000 - 200.000
        ->assertSee('Rp 220.000')     // Tunai: 50.000 - 30.000 + 200.000
        ->assertSee('GoPay')->assertSee('Belum didaftarkan')
        ->assertSee('Rp 1.500.000');  // total: 1.300.000 + 220.000 - 20.000

    // Transfer tidak memengaruhi pemasukan/pengeluaran (laporan).
    expect(Transaction::withoutGlobalScopes()->count())->toBe(3);
});

test('ganti nama dompet ikut memperbarui transaksi lama', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/wallets', ['name' => 'Gopay', 'icon' => 'smartphone', 'opening_balance' => '0']);
    Transaction::factory()->forUser($user)->create(['wallet' => 'Gopay']);
    $wallet = asWorkspace($user, fn () => Wallet::first());

    $this->patch("/wallets/{$wallet->id}", ['name' => 'GoPay', 'icon' => 'smartphone', 'opening_balance' => '10.000'])->assertRedirect();

    expect(Transaction::withoutGlobalScopes()->first()->wallet)->toBe('GoPay')
        ->and($wallet->fresh()->opening_balance)->toBe(10000);
});

test('dompet yang masih dipakai tidak bisa dihapus, nama dompet unik per workspace', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/wallets', ['name' => 'OVO', 'icon' => 'smartphone', 'opening_balance' => '']);
    Transaction::factory()->forUser($user)->create(['wallet' => 'OVO']);
    $wallet = asWorkspace($user, fn () => Wallet::first());

    $this->delete("/wallets/{$wallet->id}")->assertSessionHas('error');
    expect($wallet->fresh())->not->toBeNull();

    $this->post('/wallets', ['name' => 'OVO', 'icon' => 'smartphone', 'opening_balance' => '0'])->assertSessionHasErrors('name');

    // Workspace lain boleh memakai nama yang sama.
    $this->actingAs(User::factory()->create())->post('/wallets', ['name' => 'OVO', 'icon' => 'smartphone', 'opening_balance' => '0'])->assertSessionHasNoErrors();
});

test('transfer divalidasi: dompet berbeda dan milik workspace sendiri', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($other)->post('/wallets', ['name' => 'Asing', 'icon' => 'payments', 'opening_balance' => '0']);
    $foreign = asWorkspace($other, fn () => Wallet::first());

    $this->actingAs($user)->post('/wallets', ['name' => 'A', 'icon' => 'payments', 'opening_balance' => '0']);
    $mine = asWorkspace($user, fn () => Wallet::first());

    $this->post('/wallets/transfers', ['from_wallet_id' => $mine->id, 'to_wallet_id' => $mine->id, 'amount' => '1000', 'transfer_date' => now()->toDateString()])
        ->assertSessionHasErrors('to_wallet_id');
    $this->post('/wallets/transfers', ['from_wallet_id' => $mine->id, 'to_wallet_id' => $foreign->id, 'amount' => '1000', 'transfer_date' => now()->toDateString()])
        ->assertSessionHasErrors('to_wallet_id');
    $this->patch("/wallets/{$foreign->id}", ['name' => 'X', 'icon' => 'payments', 'opening_balance' => '0'])->assertNotFound();

    expect(WalletTransfer::withoutGlobalScopes()->count())->toBe(0);
});

test('form transaksi menyarankan dompet terdaftar', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/wallets', ['name' => 'Jago Kantong', 'icon' => 'account_balance', 'opening_balance' => '0']);

    $this->get('/transactions/create')->assertSee('<option value="Jago Kantong">', false);
});

/* ---------- Transaksi rutin ---------- */

test('transaksi rutin bulanan langsung dicatat jika jatuh tempo, lalu idempotent', function () {
    $this->travelTo(Carbon::parse('2026-12-10 08:00'));
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/recurring', [
        'type' => 'expense', 'amount' => '850.000', 'note' => 'Bayar kos', 'wallet' => 'BCA', 'category_id' => moneyCat($user, 'Tagihan')->id,
        'frequency' => 'monthly', 'month_day' => 5, 'weekday' => 1, 'start_date' => '2026-11-01',
    ])->assertRedirect()->assertSessionHasNoErrors();

    // 5 Nov dan 5 Des sudah lewat -> dua transaksi.
    $txs = Transaction::withoutGlobalScopes()->orderBy('transaction_date')->get();
    expect($txs)->toHaveCount(2)
        ->and($txs->pluck('transaction_date')->map->toDateString()->all())->toBe(['2026-11-05', '2026-12-05'])
        ->and($txs[0]->source)->toBe('recurring')
        ->and($txs[0]->amount)->toBe(850000)
        ->and($txs[0]->user_id)->toBe($user->id);

    $item = RecurringTransaction::withoutGlobalScopes()->first();
    expect($item->next_run_on->toDateString())->toBe('2027-01-05');

    // Menjalankan ulang tidak menggandakan.
    app(RecurringRunner::class)->runDue();
    expect(Transaction::withoutGlobalScopes()->count())->toBe(2);

    $this->travelTo(Carbon::parse('2027-01-05 00:30'));
    $this->artisan('recurring:run')->assertSuccessful();
    expect(Transaction::withoutGlobalScopes()->count())->toBe(3);
});

test('tanggal 31 jatuh di hari terakhir bulan pendek, mingguan maju 7 hari', function () {
    $item = new RecurringTransaction(['frequency' => 'monthly', 'day' => 31]);
    expect($item->firstOccurrenceFrom(Carbon::parse('2027-02-10'))->toDateString())->toBe('2027-02-28')
        ->and($item->occurrenceAfter(Carbon::parse('2027-02-28'))->toDateString())->toBe('2027-03-31');

    $weekly = new RecurringTransaction(['frequency' => 'weekly', 'day' => 1]); // Senin
    expect($weekly->firstOccurrenceFrom(Carbon::parse('2026-12-10'))->toDateString())->toBe('2026-12-14')
        ->and($weekly->occurrenceAfter(Carbon::parse('2026-12-14'))->toDateString())->toBe('2026-12-21');
});

test('transaksi rutin yang dijeda tidak dicatat, dan validasi kategori sesuai tipe', function () {
    $this->travelTo(Carbon::parse('2026-12-10'));
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/recurring', [
        'type' => 'income', 'amount' => '1000', 'note' => 'Gaji', 'wallet' => 'BCA', 'category_id' => moneyCat($user, 'Tagihan')->id,
        'frequency' => 'monthly', 'month_day' => 25, 'start_date' => '2026-12-10',
    ])->assertSessionHasErrors('category_id');

    $this->post('/recurring', [
        'type' => 'income', 'amount' => '3.000.000', 'note' => 'Gaji', 'wallet' => 'BCA',
        'frequency' => 'monthly', 'month_day' => 25, 'start_date' => '2026-12-10',
    ])->assertSessionHasNoErrors();
    $item = RecurringTransaction::withoutGlobalScopes()->first();
    $this->patch("/recurring/{$item->id}/toggle")->assertRedirect();
    expect($item->fresh()->active)->toBeFalse();

    $this->travelTo(Carbon::parse('2026-12-26'));
    app(RecurringRunner::class)->runDue();
    expect(Transaction::withoutGlobalScopes()->count())->toBe(0);
});

test('transaksi rutin workspace lain tidak bisa diubah', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post('/recurring', [
        'type' => 'expense', 'amount' => '50.000', 'note' => 'Spotify', 'wallet' => 'Tunai',
        'frequency' => 'monthly', 'month_day' => 1, 'start_date' => now()->addDay()->toDateString(),
    ]);
    $item = RecurringTransaction::withoutGlobalScopes()->first();

    $this->actingAs(User::factory()->create())->delete("/recurring/{$item->id}")->assertNotFound();
    expect($item->fresh())->not->toBeNull();
});

/* ---------- Target tabungan ---------- */

test('target tabungan: setor, tarik, tercapai, dan setoran per bulan', function () {
    $this->travelTo(Carbon::parse('2026-12-01'));
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/goals', ['name' => 'Laptop', 'icon' => 'laptop_mac', 'target_amount' => '6.000.000', 'deadline' => '2027-06-01'])->assertSessionHasNoErrors();
    $goal = SavingsGoal::withoutGlobalScopes()->first();

    $this->post("/goals/{$goal->id}/deposits", ['direction' => 'in', 'amount' => '1.000.000'])->assertSessionHasNoErrors();
    $this->post("/goals/{$goal->id}/deposits", ['direction' => 'out', 'amount' => '2.000.000'])->assertSessionHasErrors('amount');
    $this->post("/goals/{$goal->id}/deposits", ['direction' => 'out', 'amount' => '200.000'])->assertSessionHasNoErrors();

    $goal = asWorkspace($user, fn () => SavingsGoal::withSum('deposits', 'amount')->first());
    expect($goal->savedAmount())->toBe(800000)
        ->and($goal->percent())->toBe(13)
        ->and($goal->monthlyNeeded())->toBe(866667); // 5.200.000 / 6 bulan

    $this->get('/goals')->assertOk()->assertSee('Laptop')->assertSee('Rp 800.000');

    $this->post("/goals/{$goal->id}/deposits", ['direction' => 'in', 'amount' => '5.200.000'])
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'tercapai'));
    expect($goal->fresh()->achieved_at)->not->toBeNull()
        ->and(GoalDeposit::withoutGlobalScopes()->count())->toBe(3);
});

test('target tabungan milik workspace lain tidak bisa disetor', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post('/goals', ['name' => 'Liburan', 'icon' => 'flight', 'target_amount' => '1.000.000']);
    $goal = SavingsGoal::withoutGlobalScopes()->first();

    $this->actingAs(User::factory()->create())->post("/goals/{$goal->id}/deposits", ['direction' => 'in', 'amount' => '1000'])->assertNotFound();
    expect(GoalDeposit::withoutGlobalScopes()->count())->toBe(0);
});
