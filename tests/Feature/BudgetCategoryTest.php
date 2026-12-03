<?php

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetSummary;
use Illuminate\Support\Carbon;

test('anggaran dibuat lalu diperbarui (upsert) per kategori per bulan', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $cat = Category::where('type', 'expense')->first();

    $this->post('/budgets', ['category_id' => $cat->id, 'month' => '2026-12', 'amount' => '500.000'])->assertRedirect();
    $this->post('/budgets', ['category_id' => $cat->id, 'month' => '2026-12', 'amount' => '750.000'])->assertRedirect();

    expect(Budget::count())->toBe(1)->and(Budget::first()->amount)->toBe(750000);
});

test('anggaran hanya untuk kategori pengeluaran milik sendiri', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($user);

    $this->post('/budgets', ['category_id' => Category::where('type', 'income')->first()->id, 'month' => '2026-12', 'amount' => 100000])
        ->assertSessionHasErrors('category_id');
    $this->post('/budgets', [
        'category_id' => Category::withoutGlobalScopes()->where('workspace_id', $other->current_workspace_id)->where('type', 'expense')->first()->id,
        'month' => '2026-12', 'amount' => 100000,
    ])->assertSessionHasErrors('category_id');
});

test('progres anggaran menghitung pengeluaran bulan berjalan', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $cat = Category::where('type', 'expense')->first();
    Budget::create(['category_id' => $cat->id, 'month' => '2026-12-01', 'amount' => 100000]);
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'category_id' => $cat->id, 'amount' => 85000, 'transaction_date' => '2026-12-10']);
    Transaction::factory()->forUser($user)->create(['type' => 'expense', 'category_id' => $cat->id, 'amount' => 99000, 'transaction_date' => '2026-11-30']);

    $summary = app(BudgetSummary::class)->forMonth(Carbon::parse('2026-12-01'));

    expect($summary['items'][0])
        ->spent->toBe(85000)
        ->percent->toBe(85)
        ->status->toBe('warning');

    $this->get('/budgets?month=2026-12')->assertOk()->assertSee('Hampir habis');
});

test('salin anggaran dari bulan lalu', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $cat = Category::where('type', 'expense')->first();
    Budget::create(['category_id' => $cat->id, 'month' => '2026-11-01', 'amount' => 300000]);

    $this->post('/budgets/copy', ['month' => '2026-12'])->assertRedirect();

    expect(Budget::whereDate('month', '2026-12-01')->value('amount'))->toBe(300000);
});

test('anggaran workspace lain tidak bisa dihapus', function () {
    $budget = Budget::factory()->create();
    $this->actingAs(User::factory()->create())->delete("/budgets/{$budget->id}")->assertNotFound();
});

test('kategori bisa ditambah, diubah, dan dihapus; nama unik per tipe', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/categories', ['name' => 'Kopi', 'type' => 'expense', 'icon' => 'local_cafe'])->assertSessionHasNoErrors();
    $this->post('/categories', ['name' => 'Kopi', 'type' => 'expense'])->assertSessionHasErrors('name');
    $this->post('/categories', ['name' => 'Kopi', 'type' => 'income'])->assertSessionHasNoErrors();

    $kopi = Category::where('name', 'Kopi')->where('type', 'expense')->first();
    expect($kopi->icon)->toBe('local_cafe');

    $tx = Transaction::factory()->forUser($user)->create(['type' => 'expense', 'category_id' => $kopi->id]);

    $this->patch("/categories/{$kopi->id}", ['name' => 'Ngopi'])->assertSessionHasNoErrors();
    expect($kopi->fresh()->name)->toBe('Ngopi');

    $this->patch("/categories/{$kopi->id}", ['name' => 'Ngopi', 'type' => 'income'])->assertSessionHasErrors('type');

    $this->delete("/categories/{$kopi->id}")->assertRedirect();
    expect($tx->fresh()->category_id)->toBeNull();
});

test('kategori workspace lain tidak bisa diubah', function () {
    $other = User::factory()->create();
    $cat = Category::withoutGlobalScopes()->where('workspace_id', $other->current_workspace_id)->first();

    $this->actingAs(User::factory()->create())->patch("/categories/{$cat->id}", ['name' => 'Hack'])->assertNotFound();
});
