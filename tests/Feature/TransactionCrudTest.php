<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

function expenseCategory(User $user, string $name = 'Makan & minum'): Category
{
    return Category::withoutGlobalScopes()
        ->where('workspace_id', $user->current_workspace_id)
        ->where('type', 'expense')->where('name', $name)->firstOrFail();
}

test('index menampilkan transaksi milik workspace sendiri saja', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Transaction::factory()->forUser($user)->create(['note' => 'Kopi punyaku']);
    Transaction::factory()->forUser($other)->create(['note' => 'Rahasia orang lain']);

    $this->actingAs($user)->get('/transactions')
        ->assertOk()
        ->assertSee('Kopi punyaku')
        ->assertDontSee('Rahasia orang lain');
});

test('pencarian mencocokkan catatan, dompet, dan nama kategori', function () {
    $user = User::factory()->create();
    Transaction::factory()->forUser($user)->create(['note' => 'Warteg Bahari', 'wallet' => 'Tunai', 'type' => 'expense', 'category_id' => expenseCategory($user)->id]);
    Transaction::factory()->forUser($user)->create(['note' => 'Tiket kereta', 'wallet' => 'GoPay', 'type' => 'expense', 'category_id' => expenseCategory($user, 'Transportasi')->id]);

    $this->actingAs($user);
    $this->get('/transactions?q=warteg')->assertSee('Warteg Bahari')->assertDontSee('Tiket kereta');
    $this->get('/transactions?q=gopay')->assertSee('Tiket kereta')->assertDontSee('Warteg Bahari');
    $this->get('/transactions?q=transport')->assertSee('Tiket kereta')->assertDontSee('Warteg Bahari');
});

test('filter tipe dan kategori bekerja', function () {
    $user = User::factory()->create();
    Transaction::factory()->forUser($user)->create(['note' => 'Gaji bulanan', 'type' => 'income', 'category_id' => null]);
    Transaction::factory()->forUser($user)->create(['note' => 'Bakso', 'type' => 'expense', 'category_id' => expenseCategory($user)->id]);

    $this->actingAs($user);
    $this->get('/transactions?type=income')->assertSee('Gaji bulanan')->assertDontSee('Bakso');
    $this->get('/transactions?category_id='.expenseCategory($user)->id)->assertSee('Bakso')->assertDontSee('Gaji bulanan');
});

test('pagination 15 per halaman dan membawa query pencarian', function () {
    $user = User::factory()->create();
    Transaction::factory()->count(20)->forUser($user)->create(['note' => 'Jajan']);

    $this->actingAs($user)->get('/transactions?q=jajan')
        ->assertOk()
        ->assertSee('Menampilkan 1–15 dari 20 transaksi')
        ->assertSee('page=2', false)
        ->assertSee('q=jajan', false);

    $this->get('/transactions?q=jajan&page=2')->assertSee('Menampilkan 16–20 dari 20 transaksi');
});

test('halaman create tampil dan transaksi bisa disimpan', function () {
    $user = User::factory()->create();
    $category = expenseCategory($user);

    $this->actingAs($user)->get('/transactions/create')->assertOk()->assertSee('Catat transaksi');

    $this->post('/transactions', [
        'type' => 'expense',
        'amount' => '22.000',
        'transaction_date' => '2026-12-02',
        'category_id' => $category->id,
        'wallet' => 'GoPay',
        'note' => 'Warteg Bahari',
    ])->assertRedirect('/transactions')->assertSessionHas('success');

    $tx = Transaction::firstOrFail();
    expect($tx->amount)->toBe(22000)
        ->and($tx->user_id)->toBe($user->id)
        ->and($tx->workspace_id)->toBe($user->current_workspace_id)
        ->and($tx->source)->toBe('manual');
});

test('validasi menolak input tidak valid', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from('/transactions/create')->post('/transactions', [
        'type' => 'transfer',
        'amount' => '0',
        'transaction_date' => 'bukan-tanggal',
        'wallet' => '',
    ])->assertRedirect('/transactions/create')
        ->assertSessionHasErrors(['type', 'amount', 'transaction_date', 'wallet']);

    expect(Transaction::count())->toBe(0);
});

test('kategori workspace lain atau tipe berbeda ditolak', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $base = ['type' => 'expense', 'amount' => 5000, 'transaction_date' => '2026-12-01', 'wallet' => 'Tunai'];

    $this->actingAs($user)->post('/transactions', $base + ['category_id' => expenseCategory($other)->id])
        ->assertSessionHasErrors('category_id');

    $incomeCat = Category::where('type', 'income')->first();
    $this->post('/transactions', $base + ['category_id' => $incomeCat->id])
        ->assertSessionHasErrors('category_id');
});

test('transaksi bisa diedit dan diperbarui', function () {
    $user = User::factory()->create();
    $tx = Transaction::factory()->forUser($user)->create(['type' => 'expense', 'amount' => 10000, 'category_id' => null]);

    $this->actingAs($user)->get("/transactions/{$tx->id}/edit")->assertOk()->assertSee('Edit transaksi');

    $this->put("/transactions/{$tx->id}", [
        'type' => 'income',
        'amount' => '1.500.000',
        'transaction_date' => '2026-12-01',
        'wallet' => 'Rekening bank',
        'note' => 'Honor desain',
    ])->assertRedirect('/transactions');

    expect($tx->fresh())
        ->type->toBe('income')
        ->amount->toBe(1500000)
        ->note->toBe('Honor desain');
});

test('transaksi bisa dihapus', function () {
    $user = User::factory()->create();
    $tx = Transaction::factory()->forUser($user)->create();

    $this->actingAs($user)->delete("/transactions/{$tx->id}")->assertRedirect();

    expect(Transaction::withoutGlobalScopes()->find($tx->id))->toBeNull();
});

test('transaksi workspace lain menghasilkan 404 untuk edit, update, dan hapus', function () {
    $user = User::factory()->create();
    $tx = Transaction::factory()->forUser(User::factory()->create())->create();

    $this->actingAs($user);
    $this->get("/transactions/{$tx->id}/edit")->assertNotFound();
    $this->put("/transactions/{$tx->id}", ['amount' => 1])->assertNotFound();
    $this->delete("/transactions/{$tx->id}")->assertNotFound();

    expect(Transaction::withoutGlobalScopes()->find($tx->id))->not->toBeNull();
});

test('tamu dan trial habis tidak bisa mengakses CRUD', function () {
    $this->get('/transactions')->assertRedirect(route('login'));
    $this->post('/transactions', [])->assertRedirect(route('login'));

    $expired = User::factory()->trialExpired()->create();
    $this->actingAs($expired)->get('/transactions')->assertRedirect(route('upgrade'));
    $this->post('/transactions', [])->assertRedirect(route('upgrade'));
});
