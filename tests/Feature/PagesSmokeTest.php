<?php

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;

test('semua halaman utama tampil tanpa error', function () {
    $user = User::factory()->create();
    Transaction::factory()->count(20)->forUser($user)->create();
    Budget::factory()->create(['workspace_id' => $user->current_workspace_id]);
    $tx = Transaction::withoutGlobalScopes()->where('user_id', $user->id)->first();

    $this->actingAs($user);
    foreach (['/dashboard', '/transactions', '/transactions?q=kopi&type=expense', '/transactions/create',
        "/transactions/{$tx->id}/edit", '/budgets', '/categories', '/more', '/assistant', '/profile', '/settings', '/wallets', '/goals', '/recurring', '/reports'] as $url) {
        $this->get($url)->assertOk();
    }
});
