<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Tenancy\CurrentWorkspace;

test('user baru otomatis punya workspace pribadi dan kategori default', function () {
    $user = User::factory()->create();

    expect($user->current_workspace_id)->not->toBeNull()
        ->and($user->belongsToWorkspace($user->current_workspace_id))->toBeTrue()
        ->and($user->currentWorkspace->owner_id)->toBe($user->id)
        ->and(Category::withoutGlobalScopes()->where('workspace_id', $user->current_workspace_id)->count())
        ->toBe(count(config('kasku.default_categories.expense')) + count(config('kasku.default_categories.income')));
});

test('query transaksi otomatis dibatasi ke workspace user yang login', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    Transaction::factory()->count(3)->forUser($alice)->create();
    Transaction::factory()->count(2)->forUser($bob)->create();

    $this->actingAs($alice);
    expect(Transaction::count())->toBe(3)
        ->and(Transaction::pluck('workspace_id')->unique()->all())->toBe([$alice->current_workspace_id])
        ->and(Category::pluck('workspace_id')->unique()->all())->toBe([$alice->current_workspace_id]);

    $this->actingAs($bob);
    expect(Transaction::count())->toBe(2);
});

test('transaksi milik workspace lain tidak bisa ditemukan', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $bobTx = Transaction::factory()->forUser($bob)->create();

    $this->actingAs($alice);

    expect(Transaction::find($bobTx->id))->toBeNull()
        ->and($alice->can('view', $bobTx))->toBeFalse()
        ->and($alice->can('update', $bobTx))->toBeFalse()
        ->and($alice->can('delete', $bobTx))->toBeFalse()
        ->and($bob->can('update', $bobTx))->toBeTrue();
});

test('workspace_id terisi otomatis dari workspace aktif saat membuat data', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $tx = Transaction::create([
        'user_id' => $user->id,
        'type' => 'expense',
        'amount' => 15000,
        'transaction_date' => now()->toDateString(),
        'wallet' => 'Tunai',
        'note' => 'Kopi',
    ]);

    expect($tx->workspace_id)->toBe($user->current_workspace_id)
        ->and($tx->source)->toBe('manual');
});

test('membuat data tanpa workspace aktif ditolak', function () {
    Transaction::create([
        'user_id' => User::factory()->create()->id,
        'type' => 'expense',
        'amount' => 1000,
        'transaction_date' => now()->toDateString(),
    ]);
})->throws(LogicException::class);

test('job dapat berjalan dalam konteks workspace tertentu', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    Transaction::factory()->count(2)->forUser($alice)->create();
    Transaction::factory()->count(4)->forUser($bob)->create();

    $count = app(CurrentWorkspace::class)->runAs($bob->current_workspace_id, fn () => Transaction::count());

    expect($count)->toBe(4);
});
