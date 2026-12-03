<x-app-layout title="Akses seumur hidup">
    <div class="max-w-lg w-full mx-auto flex flex-col gap-lg">
        <section class="card p-2xl flex flex-col gap-lg">
            @if ($user->hasLifetime())
                <div class="flex flex-col gap-sm">
                    <span class="w-12 h-12 rounded-md bg-income-soft text-on-income-soft inline-flex items-center justify-center">
                        <x-icon name="verified" fill class="text-[24px]" />
                    </span>
                    <h2 class="text-headline-lg-mobile text-on-surface">Akses seumur hidup aktif</h2>
                    <p class="text-body-md text-muted">Aktif sejak {{ $user->lifetime_at->translatedFormat('j F Y') }}. Terima kasih sudah mendukung KasKu AI!</p>
                </div>
                <a href="{{ route('dashboard') }}" class="btn-primary w-full">Kembali ke beranda</a>
            @else
                <div class="flex flex-col gap-sm">
                    <span class="w-12 h-12 rounded-md bg-primary-soft text-primary inline-flex items-center justify-center">
                        <x-icon name="verified_user" class="text-[24px]" />
                    </span>
                    @if ($user->onTrial())
                        <h2 class="text-headline-lg-mobile text-on-surface">Lanjutkan tanpa batas waktu</h2>
                        <p class="text-body-md text-muted">Trial-mu masih berjalan sampai {{ $user->trial_ends_at->translatedFormat('j F Y, H:i') }}. Upgrade kapan saja; datamu tetap sama.</p>
                    @else
                        <h2 class="text-headline-lg-mobile text-on-surface">Masa trial {{ config('billing.trial_days') }} harimu sudah selesai</h2>
                        <p class="text-body-md text-muted">Tenang, trial kamu sudah berakhir tapi semua catatan transaksimu tetap aman tersimpan. Aktifkan akses seumur hidup sekali bayar untuk melanjutkan.</p>
                    @endif
                </div>

                <div class="bg-primary-soft border border-primary/20 rounded-lg p-lg flex flex-col gap-xs">
                    <span class="text-label-sm text-on-primary-soft">Sekali bayar, selama layanan beroperasi</span>
                    <span class="text-headline-lg-mobile text-primary amount">{{ rupiah($price) }}</span>
                </div>

                <div class="flex flex-col gap-sm">
                    <span class="field-label">Metode pembayaran (via Midtrans)</span>
                    <p class="text-body-md text-muted">QRIS, GoPay, ShopeePay, virtual account bank, dan lainnya dipilih di jendela pembayaran.</p>
                </div>

                <button type="button" disabled class="btn-primary w-full" title="Aktif di Tahap 3">Bayar sekarang (segera tersedia)</button>
            @endif
        </section>
        <p class="text-center text-label-sm text-muted">Data tetap milikmu · Pembayaran tidak pernah ditandai lunas dari browser</p>
    </div>
</x-app-layout>
