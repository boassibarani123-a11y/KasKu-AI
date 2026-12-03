<?php

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\URL;

test('user dengan trial aktif bisa mengakses beranda', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertSee('Masa trial tersisa');
});

test('user dengan trial habis diarahkan ke halaman upgrade', function () {
    $user = User::factory()->trialExpired()->create();

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('upgrade'));
    $this->actingAs($user)->get('/upgrade')->assertOk()->assertSee('trial kamu sudah berakhir');
});

test('request JSON dengan trial habis mendapat 402', function () {
    $user = User::factory()->trialExpired()->create();

    $this->actingAs($user)->getJson('/dashboard')
        ->assertStatus(402)
        ->assertJsonPath('upgrade_url', route('upgrade'));
});

test('user lifetime tetap punya akses walau trial habis', function () {
    $user = User::factory()->trialExpired()->lifetime()->create();

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Masa trial tersisa');
});

test('email belum terverifikasi tidak bisa mengakses fitur utama', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('verification.notice'));
    expect($user->fresh()->trial_ends_at)->toBeNull();
});

test('tamu diarahkan ke login', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

test('trial 3 hari dimulai saat email pertama kali terverifikasi', function () {
    $this->freezeSecond();
    $user = User::factory()->unverified()->create();

    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id, 'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url);

    expect($user->fresh()->trial_ends_at->equalTo(now()->addDays(config('billing.trial_days'))))->toBeTrue();
});

test('trial hanya sekali per akun', function () {
    $user = User::factory()->trialExpired()->create();
    $endedAt = $user->trial_ends_at;

    $user->startTrial();

    expect($user->fresh()->trial_ends_at->equalTo($endedAt))->toBeTrue()
        ->and($user->fresh()->hasAccess())->toBeFalse();
});

test('data user tetap utuh dan bisa diakses lagi setelah lifetime aktif', function () {
    $user = User::factory()->trialExpired()->create();
    Transaction::factory()->count(3)->forUser($user)->create();

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('upgrade'));

    $user->forceFill(['lifetime_at' => now()])->save();

    $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
    expect(Transaction::withoutGlobalScopes()->where('user_id', $user->id)->count())->toBe(3);
});

test('kolom akses tidak bisa diisi lewat mass assignment', function () {
    $user = User::factory()->trialExpired()->create();

    $user->fill(['lifetime_at' => now(), 'trial_ends_at' => now()->addYear()])->save();

    expect($user->fresh()->hasAccess())->toBeFalse();
});
