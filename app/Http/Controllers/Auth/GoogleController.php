<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Login dengan Google belum dikonfigurasi.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::info('Google OAuth gagal', ['error' => $e->getMessage()]);

            return redirect()->route('login')
                ->withErrors(['email' => 'Login dengan Google dibatalkan atau gagal. Silakan coba lagi.']);
        }

        $emailVerified = (bool) ($googleUser->getRaw()['email_verified'] ?? $googleUser->user['email_verified'] ?? false);

        if (! $googleUser->getEmail() || ! $emailVerified) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Email akun Google kamu belum terverifikasi.']);
        }

        $user = $this->findOrCreateUser($googleUser);

        if ($user === null) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Email Google ini belum punya akun KasKu. Minta admin membuatkan akun dulu.']);
        }

        if ($user->isDisabled()) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun ini dinonaktifkan. Hubungi admin.']);
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /** Null bila email belum terdaftar dan pendaftaran publik ditutup. */
    private function findOrCreateUser(SocialiteUser $googleUser): ?User
    {
        return DB::transaction(function () use ($googleUser) {
            $user = User::where('google_id', $googleUser->getId())->first()
                ?? User::where('email', Str::lower($googleUser->getEmail()))->first();

            if ($user === null && ! config('kasku.registration_open')) {
                return null;
            }

            if ($user === null) {
                $user = User::create([
                    'name' => $googleUser->getName() ?: Str::before($googleUser->getEmail(), '@'),
                    'email' => Str::lower($googleUser->getEmail()),
                    'password' => null,
                ]);
            }

            $attributes = [
                'google_id' => $googleUser->getId(),
                'avatar_url' => $googleUser->getAvatar(),
            ];

            if (! $user->hasVerifiedEmail()) {
                // Akun manual yang belum diverifikasi diambil alih oleh pemilik email asli:
                // reset password agar pendaftar yang tidak sah tidak bisa login lagi.
                if ($user->password !== null) {
                    $attributes['password'] = Str::random(40);
                }
                $attributes['email_verified_at'] = now();
            }

            $wasUnverified = ! $user->hasVerifiedEmail();
            $user->forceFill($attributes)->save();

            if ($wasUnverified) {
                event(new Verified($user));
            }

            return $user;
        });
    }
}
