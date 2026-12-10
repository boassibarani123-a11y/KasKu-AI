<x-guest-layout title="Masuk">
    <header class="flex flex-col gap-xs">
        <h1 class="text-headline-lg-mobile text-on-surface">Selamat datang kembali</h1>
        <p class="text-body-md text-muted">Masuk untuk melihat catatan dan anggaranmu.</p>
    </header>

    <x-auth-session-status :status="session('status')" />

    <x-google-button label="Masuk dengan Google" />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-md">
        @csrf
        <div class="flex flex-col gap-xs">
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="flex flex-col gap-xs">
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata sandi" />
                @if (Route::has('password.request'))
                    <a class="text-label-md text-primary hover:underline" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                @endif
            </div>
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-sm min-h-[44px]">
            <input id="remember_me" type="checkbox" class="rounded border-border text-primary focus:ring-primary" name="remember">
            <span class="text-body-md text-on-surface">Ingat saya</span>
        </label>

        <button type="submit" class="btn-primary w-full">Masuk ke KasKu AI</button>
    </form>

    <p class="text-body-md text-muted text-center">
        @if (config('kasku.registration_open'))
            Belum punya akun? <a href="{{ route('register') }}" class="text-label-md text-primary hover:underline">Daftar di sini</a>
        @else
            Belum punya akun? Minta admin KasKu membuatkan akun untukmu.
        @endif
    </p>
</x-guest-layout>
