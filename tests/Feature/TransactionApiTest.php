<?php

use App\Models\Transaction;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('register API ditolak saat pendaftaran ditutup (default)', function () {
    $this->postJson('/api/register', [
        'name' => 'Raka', 'email' => 'raka@example.com',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
    ])->assertForbidden();
    expect(User::where('email', 'raka@example.com')->exists())->toBeFalse();
});

test('register API membuat akun dan mengembalikan token bila pendaftaran dibuka', function () {
    config(['kasku.registration_open' => true]);
    $this->postJson('/api/register', [
        'name' => 'Raka', 'email' => 'RAKA@example.com',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
    ])->assertCreated()
        ->assertJsonStructure(['message', 'token', 'token_type', 'user' => ['id', 'email', 'is_admin']])
        ->assertJsonPath('user.email', 'raka@example.com')
        ->assertJsonPath('user.email_verified', false);
});

test('login API dengan kredensial benar dan salah', function () {
    User::factory()->create(['email' => 'demo@kasku.test']);

    $this->postJson('/api/login', ['email' => 'demo@kasku.test', 'password' => 'password'])
        ->assertOk()->assertJsonStructure(['token', 'user']);

    $this->postJson('/api/login', ['email' => 'demo@kasku.test', 'password' => 'salah'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});

test('akun Google tanpa password tidak bisa login API', function () {
    User::factory()->google()->create(['email' => 'g@gmail.com']);

    $this->postJson('/api/login', ['email' => 'g@gmail.com', 'password' => ''])->assertUnprocessable();
    $this->postJson('/api/login', ['email' => 'g@gmail.com', 'password' => 'apa saja'])->assertUnprocessable();
});

test('login API dibatasi rate limit', function () {
    User::factory()->create(['email' => 'demo@kasku.test']);

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/login', ['email' => 'demo@kasku.test', 'password' => 'salah']);
    }

    $this->postJson('/api/login', ['email' => 'demo@kasku.test', 'password' => 'password'])->assertStatus(429);
});

test('logout API mencabut token yang dipakai', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/logout')->assertOk();

    expect($user->tokens()->count())->toBe(0);
});

test('API transaksi butuh token', function () {
    $this->getJson('/api/transactions')->assertUnauthorized();
});

test('GET /api/transactions mengembalikan data workspace sendiri dengan pagination dan pencarian', function () {
    $user = User::factory()->create();
    Transaction::factory()->count(3)->forUser($user)->create(['note' => 'Kopi']);
    Transaction::factory()->forUser($user)->create(['note' => 'Bensin']);
    Transaction::factory()->count(2)->forUser(User::factory()->create())->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/transactions')
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonStructure(['data' => [['id', 'type', 'amount', 'transaction_date', 'wallet', 'note', 'category']], 'links', 'meta']);

    $this->getJson('/api/transactions?q=kopi&per_page=2')
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3);
});

test('POST /api/transactions membuat transaksi', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/transactions', [
        'type' => 'expense', 'amount' => 18500, 'transaction_date' => '2026-12-02',
        'wallet' => 'GoPay', 'note' => 'Gojek',
    ])->assertCreated()
        ->assertJsonPath('data.amount', 18500)
        ->assertJsonPath('data.user_id', $user->id)
        ->assertJsonPath('data.workspace_id', $user->current_workspace_id);

    $this->postJson('/api/transactions', ['type' => 'x'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type', 'amount', 'transaction_date', 'wallet']);
});

test('GET, PUT, DELETE /api/transactions/{id}', function () {
    $user = User::factory()->create();
    $tx = Transaction::factory()->forUser($user)->create(['amount' => 1000]);
    Sanctum::actingAs($user);

    $this->getJson("/api/transactions/{$tx->id}")->assertOk()->assertJsonPath('data.id', $tx->id);

    $this->putJson("/api/transactions/{$tx->id}", ['amount' => 2500, 'note' => 'Diubah'])
        ->assertOk()
        ->assertJsonPath('data.amount', 2500)
        ->assertJsonPath('data.note', 'Diubah');

    $this->deleteJson("/api/transactions/{$tx->id}")->assertOk();
    $this->getJson("/api/transactions/{$tx->id}")->assertNotFound();
});

test('transaksi workspace lain mengembalikan 404 di semua endpoint', function () {
    $tx = Transaction::factory()->forUser(User::factory()->create())->create();
    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/transactions/{$tx->id}")->assertNotFound()->assertJsonPath('message', 'Data tidak ditemukan.');
    $this->putJson("/api/transactions/{$tx->id}", ['amount' => 1])->assertNotFound();
    $this->deleteJson("/api/transactions/{$tx->id}")->assertNotFound();

    expect(Transaction::withoutGlobalScopes()->find($tx->id)->amount)->toBe($tx->amount);
});

test('API menolak email belum terverifikasi dan akun nonaktif (403)', function () {
    Sanctum::actingAs(User::factory()->unverified()->create());
    $this->getJson('/api/transactions')->assertForbidden();

    Sanctum::actingAs(User::factory()->disabled()->create());
    $this->getJson('/api/transactions')->assertForbidden()->assertJsonPath('message', 'Akun ini dinonaktifkan. Hubungi admin.');
});

test('akun nonaktif tidak bisa login API', function () {
    User::factory()->disabled()->create(['email' => 'off@kasku.test']);

    $this->postJson('/api/login', ['email' => 'off@kasku.test', 'password' => 'password'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});
