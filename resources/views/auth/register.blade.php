<x-guest-layout title="Daftar">
    <header class="flex flex-col gap-xs">
        <h1 class="text-headline-lg-mobile text-on-surface">Buat akun KasKu AI</h1>
        <p class="text-body-md text-muted">Mulai rapikan catatan keuangan harianmu dengan tenang.</p>
    </header>

    <x-google-button label="Daftar dengan Google" />

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-md">
        @csrf
        <div class="flex flex-col gap-xs">
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Nama panggilan" />
            <x-input-error :messages="$errors->get('name')" />
        </div>
        <div class="flex flex-col gap-xs">
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <div class="flex flex-col gap-xs">
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter" />
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <div class="flex flex-col gap-xs">
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>
        <button type="submit" class="btn-primary w-full mt-xs">Daftar sekarang</button>
        <p class="text-label-sm text-muted text-center">
            Dengan mendaftar, kamu menyetujui <a href="{{ route('legal.terms') }}" class="text-primary hover:underline">Syarat Layanan</a>
            dan <a href="{{ route('legal.privacy') }}" class="text-primary hover:underline">Kebijakan Privasi</a>.
        </p>
    </form>

    <p class="text-label-sm text-on-primary-soft text-center bg-primary-soft px-md py-sm rounded-md">
        Trial {{ config('billing.trial_days') }} hari dimulai setelah email terverifikasi. Tanpa kartu kredit.
    </p>
    <p class="text-body-md text-muted text-center">
        Sudah punya akun? <a href="{{ route('login') }}" class="text-label-md text-primary hover:underline">Masuk di sini</a>
    </p>
</x-guest-layout>
