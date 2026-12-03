<?php

use App\Models\PushSubscription;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Push\PushNotifier;
use App\Services\Push\VapidKeys;
use Illuminate\Support\Carbon;

function pushPayload(string $suffix = 'abc'): array
{
    return [
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/'.$suffix,
        'keys' => ['p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', 'auth' => 'tBHItJI5svbpez7KI4CCXg'],
    ];
}

/** Notifier palsu: mencatat siapa yang dikirimi tanpa menghubungi server push. */
function fakeNotifier(): object
{
    $fake = new class extends PushNotifier
    {
        public array $sentTo = [];

        public function enabled(): bool
        {
            return true;
        }

        public function send(User $user): int
        {
            $this->sentTo[] = $user->id;

            return 1;
        }
    };
    app()->instance(PushNotifier::class, $fake);

    return $fake;
}

test('kunci VAPID berformat base64url P-256', function () {
    $keys = VapidKeys::generate();
    $pub = base64_decode(strtr($keys['publicKey'], '-_', '+/'));
    $priv = base64_decode(strtr($keys['privateKey'], '-_', '+/'));

    expect(strlen($pub))->toBe(65)->and($pub[0])->toBe("\x04")->and(strlen($priv))->toBe(32)
        ->and($keys['publicKey'])->not->toContain('=');
});

test('notifier nonaktif tanpa kunci VAPID', function () {
    config(['kasku.push.public_key' => null, 'kasku.push.private_key' => null]);
    $user = User::factory()->create();
    PushSubscription::create(['user_id' => $user->id, 'endpoint' => 'https://x.test/1', 'endpoint_hash' => PushSubscription::hashEndpoint('https://x.test/1'), 'public_key' => 'a', 'auth_token' => 'b']);

    expect(app(PushNotifier::class)->enabled())->toBeFalse()
        ->and(app(PushNotifier::class)->send($user))->toBe(0);
});

test('halaman pengaturan tampil dan pengingat bisa disimpan', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/settings')->assertOk()->assertSee('Pengingat harian')->assertSee('Tampilan');

    $this->patch('/settings/reminder', ['reminder_enabled' => '1', 'reminder_time' => '21:30'])->assertRedirect('/settings');
    expect($user->fresh()->reminder_enabled)->toBeTrue()->and($user->fresh()->reminder_time)->toBe('21:30');

    $this->patch('/settings/reminder', ['reminder_time' => '25:00'])->assertSessionHasErrors('reminder_time');
    $this->patch('/settings/reminder', ['reminder_time' => '07:00'])->assertRedirect();
    expect($user->fresh()->reminder_enabled)->toBeFalse();
});

test('langganan push disimpan per perangkat, endpoint harus https, dan bisa dicabut', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->postJson('/settings/push', pushPayload())->assertCreated()->assertJson(['devices' => 1]);
    $this->postJson('/settings/push', pushPayload())->assertCreated()->assertJson(['devices' => 1]); // idempotent
    $this->postJson('/settings/push', ['endpoint' => 'http://evil.test/x'] + pushPayload())->assertUnprocessable();
    $this->postJson('/settings/push', ['endpoint' => 'https://a.test/x', 'keys' => ['p256dh' => '<script>', 'auth' => 'x']])->assertUnprocessable();

    // Perangkat yang sama dipakai akun lain: pindah kepemilikan, bukan duplikat.
    $other = User::factory()->create();
    $this->actingAs($other)->postJson('/settings/push', pushPayload())->assertCreated();
    expect(PushSubscription::count())->toBe(1)->and(PushSubscription::first()->user_id)->toBe($other->id);

    $this->deleteJson('/settings/push', ['endpoint' => pushPayload()['endpoint']])->assertOk()->assertJson(['devices' => 0]);
    expect(PushSubscription::count())->toBe(0);
});

test('pengingat hanya dikirim ke yang aktif, sudah lewat jamnya, dan belum mencatat hari ini', function () {
    Carbon::setTestNow('2026-12-03 20:10:00');
    $notifier = fakeNotifier();

    $make = function (array $attrs, bool $device = true) {
        $user = User::factory()->create();
        $user->forceFill($attrs)->save();
        if ($device) {
            $url = 'https://fcm.googleapis.com/fcm/send/'.$user->id;
            PushSubscription::create(['user_id' => $user->id, 'endpoint' => $url, 'endpoint_hash' => PushSubscription::hashEndpoint($url), 'public_key' => 'a', 'auth_token' => 'b']);
        }

        return $user;
    };

    $due = $make(['reminder_enabled' => true, 'reminder_time' => '20:00']);
    $later = $make(['reminder_enabled' => true, 'reminder_time' => '21:00']);
    $off = $make(['reminder_enabled' => false, 'reminder_time' => '20:00']);
    $noDevice = $make(['reminder_enabled' => true, 'reminder_time' => '20:00'], false);
    $alreadySent = $make(['reminder_enabled' => true, 'reminder_time' => '19:00', 'reminder_last_sent_on' => '2026-12-03']);
    $logged = $make(['reminder_enabled' => true, 'reminder_time' => '20:00']);
    Transaction::factory()->forUser($logged)->create(['transaction_date' => '2026-12-03']);

    $this->artisan('reminders:send')->assertSuccessful();
    expect($notifier->sentTo)->toBe([$due->id])
        ->and($logged->fresh()->reminder_last_sent_on->toDateString())->toBe('2026-12-03'); // tidak dicek ulang hari ini

    // Dijalankan lagi 5 menit kemudian: tidak ada kiriman ganda.
    $this->artisan('reminders:send')->assertSuccessful();
    expect($notifier->sentTo)->toBe([$due->id]);

    Carbon::setTestNow();
});
