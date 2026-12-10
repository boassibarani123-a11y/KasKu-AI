<?php

use App\Models\User;

test('pendaftaran publik ditutup secara default', function () {
    $this->get('/register')->assertRedirect(route('login'));

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('login'));

    $this->assertGuest();
    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
    $this->get('/login')->assertSee('Minta admin KasKu membuatkan akun');
});

test('registration screen can be rendered', function () {
    config(['kasku.registration_open' => true]);

    $this->get('/register')->assertStatus(200);
});

test('new users can register', function () {
    config(['kasku.registration_open' => true]);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});
