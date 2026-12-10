<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

function fakeGoogleUser(array $overrides = []): void
{
    $data = array_merge([
        'id' => '1234567890',
        'name' => 'Sari Wulandari',
        'email' => 'sari@gmail.com',
        'avatar' => 'https://example.com/a.png',
        'email_verified' => true,
    ], $overrides);

    $user = (new GoogleUser)->setRaw($data)->map([
        'id' => $data['id'], 'name' => $data['name'], 'email' => $data['email'], 'avatar' => $data['avatar'],
    ]);

    Socialite::shouldReceive('driver->user')->andReturn($user);
}

test('pendaftaran ditutup: email Google yang belum punya akun ditolak', function () {
    fakeGoogleUser();

    $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(User::where('email', 'sari@gmail.com')->exists())->toBeFalse();
});

test('akun yang sudah dibuat admin bisa login dengan Google bila emailnya sama', function () {
    $user = User::factory()->create(['email' => 'sari@gmail.com']);
    fakeGoogleUser();

    $this->get('/auth/google/callback')->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->google_id)->toBe('1234567890');
});

test('akun nonaktif tidak bisa login dengan Google', function () {
    User::factory()->disabled()->create(['email' => 'sari@gmail.com']);
    fakeGoogleUser();

    $this->get('/auth/google/callback')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('bila pendaftaran dibuka, login Google membuat akun baru yang sudah terverifikasi', function () {
    config(['kasku.registration_open' => true]);
    fakeGoogleUser();

    $this->get('/auth/google/callback')->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'sari@gmail.com')->first();
    $this->assertAuthenticatedAs($user);
    expect($user->google_id)->toBe('1234567890')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->current_workspace_id)->not->toBeNull()
        ->and($user->password)->toBeNull();
});

test('login Google untuk akun Google yang sudah ada memakai akun yang sama', function () {
    $existing = User::factory()->google()->create(['email' => 'sari@gmail.com']);
    fakeGoogleUser(['id' => $existing->google_id]);

    $this->get('/auth/google/callback');

    $this->assertAuthenticatedAs($existing);
    expect(User::count())->toBe(1);
});

test('akun manual belum terverifikasi diambil alih pemilik email Google dan password lama direset', function () {
    $manual = User::factory()->unverified()->create(['email' => 'sari@gmail.com']);
    $oldHash = $manual->password;
    fakeGoogleUser();

    $this->get('/auth/google/callback');

    $manual->refresh();
    $this->assertAuthenticatedAs($manual);
    expect($manual->hasVerifiedEmail())->toBeTrue()
        ->and($manual->password)->not->toBe($oldHash);
});

test('email Google yang belum terverifikasi ditolak', function () {
    fakeGoogleUser(['email_verified' => false]);

    $this->get('/auth/google/callback')->assertRedirect(route('login'));
    $this->assertGuest();
    expect(User::where('email', 'sari@gmail.com')->exists())->toBeFalse();
});
