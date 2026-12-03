<x-guest-layout title="Verifikasi email">
    <div class="flex flex-col items-center text-center gap-lg">
        <span class="w-14 h-14 rounded-full bg-primary-soft text-primary inline-flex items-center justify-center">
            <x-icon name="mark_email_unread" class="text-[28px]" />
        </span>
        <div class="flex flex-col gap-xs">
            <h1 class="text-headline-md text-on-surface">Verifikasi email kamu</h1>
            <p class="text-body-md text-muted">
                Kami sudah mengirim tautan verifikasi ke <strong class="text-on-surface">{{ auth()->user()->email }}</strong>.
                Klik tautan tersebut untuk mengaktifkan akun dan memulai trial {{ config('billing.trial_days') }} hari.
            </p>
        </div>

        @if (session('status') == 'verification-link-sent')
            <x-auth-session-status status="Tautan verifikasi baru sudah dikirim ke emailmu." class="w-full" />
        @endif

        <div class="w-full flex flex-col gap-sm">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn-primary w-full">Kirim ulang email verifikasi</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-secondary w-full">Keluar</button>
            </form>
        </div>
    </div>
</x-guest-layout>
