<?php

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'midtrans.server_key' => 'SB-Mid-server-TEST',
        'midtrans.client_key' => 'SB-Mid-client-TEST',
        'midtrans.is_production' => false,
    ]);
});

function notification(Order $order, array $overrides = []): array
{
    $payload = array_merge([
        'order_id' => $order->order_code,
        'status_code' => '200',
        'gross_amount' => number_format($order->amount, 2, '.', ''),
        'currency' => 'IDR',
        'transaction_status' => 'settlement',
        'transaction_id' => 'trx-'.$order->id,
        'payment_type' => 'qris',
        'fraud_status' => 'accept',
    ], $overrides);

    $payload['signature_key'] ??= hash('sha512',
        $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('midtrans.server_key'));

    return $payload;
}

function fakeSnap(): void
{
    Http::fake([
        'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'snap-token-123',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-123',
        ], 201),
    ]);
}

// --- Checkout ---

test('tombol bayar membuat order dan Snap token di server', function () {
    fakeSnap();
    $user = User::factory()->trialExpired()->create();

    $this->actingAs($user)->postJson('/payments')
        ->assertOk()
        ->assertJsonPath('snap_token', 'snap-token-123')
        ->assertJsonStructure(['order_code', 'status_url']);

    $order = Order::firstOrFail();
    expect($order)
        ->user_id->toBe($user->id)
        ->amount->toBe(config('billing.price'))
        ->status->toBe('pending');

    Http::assertSent(fn ($req) => $req['transaction_details']['gross_amount'] === config('billing.price')
        && $req['transaction_details']['order_id'] === $order->order_code
        && $req->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-TEST:')));
});

test('harga order mengikuti config billing', function () {
    fakeSnap();
    config(['billing.price' => 49000]);

    $this->actingAs(User::factory()->create())->postJson('/payments')->assertOk();

    expect(Order::first()->amount)->toBe(49000);
});

test('order pending yang masih berlaku dipakai ulang', function () {
    fakeSnap();
    $user = User::factory()->create();

    $first = $this->actingAs($user)->postJson('/payments')->json('order_code');
    $second = $this->postJson('/payments')->json('order_code');

    expect($second)->toBe($first)->and(Order::count())->toBe(1);
    Http::assertSentCount(1);
});

test('user lifetime tidak bisa membuat order baru', function () {
    fakeSnap();
    $this->actingAs(User::factory()->lifetime()->create())->postJson('/payments')->assertStatus(409);
    expect(Order::count())->toBe(0);
});

test('tanpa kunci Midtrans checkout ditolak dengan pesan jelas', function () {
    config(['midtrans.server_key' => null]);
    $this->actingAs(User::factory()->create())->postJson('/payments')->assertStatus(503);
});

test('kegagalan Midtrans mengembalikan 502', function () {
    Http::fake(['*' => Http::response(['error_messages' => ['x']], 401)]);
    $this->actingAs(User::factory()->create())->postJson('/payments')->assertStatus(502);
});

// --- Webhook ---

test('webhook settlement dengan signature valid menandai lunas dan mengaktifkan lifetime', function () {
    $user = User::factory()->trialExpired()->create();
    $order = Order::factory()->for($user)->create();

    $this->postJson('/payments/midtrans/notification', notification($order))
        ->assertOk()->assertJsonPath('status', 'paid');

    $order->refresh();
    expect($order->status)->toBe('paid')
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->midtrans_ref)->toBe('trx-'.$order->id)
        ->and($order->payment_type)->toBe('qris')
        ->and($order->raw_payload['transaction_status'])->toBe('settlement')
        ->and($user->fresh()->lifetime_at)->not->toBeNull()
        ->and($user->fresh()->hasAccess())->toBeTrue();

    $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
});

test('webhook tidak butuh token CSRF', function () {
    $order = Order::factory()->create();

    $this->post('/payments/midtrans/notification', notification($order))->assertOk();
});

test('webhook dengan signature tidak valid ditolak dan tidak mengubah apa pun', function () {
    $user = User::factory()->trialExpired()->create();
    $order = Order::factory()->for($user)->create();

    $this->postJson('/payments/midtrans/notification', notification($order, ['signature_key' => str_repeat('a', 128)]))
        ->assertForbidden();

    expect($order->fresh()->status)->toBe('pending')
        ->and($user->fresh()->lifetime_at)->toBeNull();
});

test('webhook tanpa signature ditolak', function () {
    $order = Order::factory()->create();
    $payload = notification($order);
    unset($payload['signature_key']);
    $payload['signature_key'] = null;

    $this->postJson('/payments/midtrans/notification', array_filter($payload))->assertForbidden();
    expect($order->fresh()->status)->toBe('pending');
});

test('signature yang dibuat dengan server key lain ditolak', function () {
    $order = Order::factory()->create();
    $payload = notification($order);
    $payload['signature_key'] = hash('sha512', $payload['order_id'].'200'.$payload['gross_amount'].'kunci-penyerang');

    $this->postJson('/payments/midtrans/notification', $payload)->assertForbidden();
});

test('nominal yang tidak cocok ditolak walau signature valid', function () {
    $user = User::factory()->trialExpired()->create();
    $order = Order::factory()->for($user)->create();

    $this->postJson('/payments/midtrans/notification', notification($order, ['gross_amount' => '1000.00']))
        ->assertStatus(422);

    expect($order->fresh()->status)->toBe('pending')
        ->and($user->fresh()->lifetime_at)->toBeNull();
});

test('order_code tidak dikenal menghasilkan 404', function () {
    $order = Order::factory()->make(['order_code' => 'KSK-TIDAK-ADA']);

    $this->postJson('/payments/midtrans/notification', notification($order))->assertNotFound();
});

test('webhook ganda diproses sekali saja (idempoten)', function () {
    $user = User::factory()->trialExpired()->create();
    $order = Order::factory()->for($user)->create();
    $payload = notification($order);

    $this->postJson('/payments/midtrans/notification', $payload)->assertJsonPath('status', 'paid');
    $paidAt = $order->fresh()->paid_at;
    $lifetimeAt = $user->fresh()->lifetime_at;

    $this->travel(10)->minutes();

    $this->postJson('/payments/midtrans/notification', $payload)->assertOk()->assertJsonPath('status', 'duplicate');
    $this->postJson('/payments/midtrans/notification', $payload)->assertOk()->assertJsonPath('status', 'duplicate');

    expect($order->fresh()->paid_at->equalTo($paidAt))->toBeTrue()
        ->and($user->fresh()->lifetime_at->equalTo($lifetimeAt))->toBeTrue();
});

test('order lunas tidak bisa diturunkan oleh notifikasi expire/cancel berikutnya', function () {
    $order = Order::factory()->create();
    $this->postJson('/payments/midtrans/notification', notification($order));

    $this->postJson('/payments/midtrans/notification', notification($order, ['transaction_status' => 'expire', 'status_code' => '407']))
        ->assertJsonPath('status', 'duplicate');

    expect($order->fresh()->status)->toBe('paid');
});

test('status pending, deny, expire dipetakan dengan benar', function (string $midtrans, string $code, string $expected) {
    $user = User::factory()->trialExpired()->create();
    $order = Order::factory()->for($user)->create();

    $this->postJson('/payments/midtrans/notification', notification($order, ['transaction_status' => $midtrans, 'status_code' => $code]))
        ->assertOk();

    expect($order->fresh()->status)->toBe($expected)
        ->and($user->fresh()->lifetime_at)->toBeNull();
})->with([
    ['pending', '201', 'pending'],
    ['deny', '202', 'failed'],
    ['cancel', '202', 'failed'],
    ['expire', '407', 'expired'],
]);

test('capture kartu dengan fraud challenge belum dianggap lunas', function () {
    $order = Order::factory()->create();

    $this->postJson('/payments/midtrans/notification', notification($order, ['transaction_status' => 'capture', 'fraud_status' => 'challenge']));

    expect($order->fresh()->status)->toBe('pending');
});

test('notifikasi pending terlambat tidak mengembalikan order yang sudah expire', function () {
    $order = Order::factory()->create();
    $this->postJson('/payments/midtrans/notification', notification($order, ['transaction_status' => 'expire', 'status_code' => '407']));

    $this->postJson('/payments/midtrans/notification', notification($order, ['transaction_status' => 'pending', 'status_code' => '201']))
        ->assertJsonPath('status', 'ignored');

    expect($order->fresh()->status)->toBe('expired');
});

// --- Halaman status & redirect frontend ---

test('redirect frontend dengan transaction_status=settlement tidak menandai lunas', function () {
    $user = User::factory()->trialExpired()->create();
    $order = Order::factory()->for($user)->create();

    $this->actingAs($user)
        ->get("/payments/{$order->order_code}?order_id={$order->order_code}&status_code=200&transaction_status=settlement")
        ->assertOk()
        ->assertSee('Menunggu pembayaran');

    expect($order->fresh()->status)->toBe('pending')->and($user->fresh()->lifetime_at)->toBeNull();
});

test('halaman status menampilkan sukses, pending, dan gagal', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $pending = Order::factory()->for($user)->create();
    $this->get("/payments/{$pending->order_code}")->assertSee('Menunggu pembayaran');

    $failed = Order::factory()->for($user)->create();
    $failed->forceFill(['status' => 'expired'])->save();
    $this->get("/payments/{$failed->order_code}")->assertSee('Pembayaran gagal diproses');

    $paid = Order::factory()->for($user)->create();
    $this->postJson('/payments/midtrans/notification', notification($paid));
    $this->get("/payments/{$paid->order_code}")->assertSee('Pembayaran berhasil')->assertSee(rupiah($paid->amount));
    $this->getJson("/payments/{$paid->order_code}/status")->assertJsonPath('status', 'paid');
});

test('order milik user lain tidak bisa dilihat', function () {
    $order = Order::factory()->create();

    $this->actingAs(User::factory()->create())->get("/payments/{$order->order_code}")->assertNotFound();
    $this->getJson("/payments/{$order->order_code}/status")->assertNotFound();
});

test('cek status menanyakan Midtrans dari server dan memverifikasi signature', function () {
    $user = User::factory()->trialExpired()->create();
    $order = Order::factory()->for($user)->create();
    Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response(notification($order))]);

    $this->actingAs($user)->post("/payments/{$order->order_code}/refresh")->assertRedirect();

    expect($order->fresh()->status)->toBe('paid')->and($user->fresh()->hasLifetime())->toBeTrue();
});

test('cek status dengan respons palsu (signature salah) tidak menandai lunas', function () {
    $user = User::factory()->trialExpired()->create();
    $order = Order::factory()->for($user)->create();
    Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response(notification($order, ['signature_key' => 'palsu']))]);

    $this->actingAs($user)->post("/payments/{$order->order_code}/refresh");

    expect($order->fresh()->status)->toBe('pending');
});

test('setelah bayar, user trial habis kembali bisa mengakses datanya', function () {
    $user = User::factory()->trialExpired()->create();
    Transaction::factory()->count(2)->forUser($user)->create();
    $order = Order::factory()->for($user)->create();

    $this->actingAs($user)->get('/transactions')->assertRedirect(route('upgrade'));
    $this->postJson('/payments/midtrans/notification', notification($order));
    $this->actingAs($user->fresh())->get('/transactions')->assertOk();
});
