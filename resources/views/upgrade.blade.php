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

                @if ($configured)
                    <div x-data="checkout(@js(route('payments.checkout')))" class="flex flex-col gap-sm">
                        <button type="button" class="btn-primary w-full" @click="pay()" :disabled="loading">
                            <span x-show="!loading">Bayar sekarang</span>
                            <span x-show="loading" x-cloak>Menyiapkan pembayaran…</span>
                        </button>
                        <p x-show="error" x-cloak x-text="error" class="field-error text-center" role="alert"></p>
                    </div>
                @else
                    <button type="button" disabled class="btn-primary w-full">Bayar sekarang</button>
                    <p class="field-error text-center">Pembayaran belum dikonfigurasi (MIDTRANS_SERVER_KEY / MIDTRANS_CLIENT_KEY kosong).</p>
                @endif

                <p class="text-label-sm text-muted text-center">
                    "Seumur hidup" = selama layanan beroperasi. Lihat <a href="{{ route('legal.terms') }}" class="text-primary hover:underline">Syarat Layanan</a>
                    &amp; <a href="{{ route('legal.refund') }}" class="text-primary hover:underline">Kebijakan Refund</a>.
                </p>

                @if ($pendingOrder)
                    <a href="{{ route('payments.show', $pendingOrder) }}" class="text-label-md text-primary hover:underline text-center">
                        Lihat status pembayaran terakhir ({{ $pendingOrder->order_code }})
                    </a>
                @endif
            @endif
        </section>
        <p class="text-center text-label-sm text-muted">Data tetap milikmu · Pembayaran tidak pernah ditandai lunas dari browser</p>
    </div>
    @if ($configured && ! $user->hasLifetime())
        @push('scripts')
            <script src="{{ config('midtrans.snap_js') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
            <script>
                function checkout(url) {
                    return {
                        loading: false,
                        error: '',
                        async pay() {
                            this.loading = true;
                            this.error = '';
                            try {
                                const res = await fetch(url, {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    },
                                });
                                const data = await res.json();
                                if (!res.ok) throw new Error(data.message || 'Gagal memulai pembayaran.');
                                // Hasil popup hanya untuk navigasi; status lunas ditentukan server via webhook.
                                const go = () => (window.location.href = data.status_url);
                                window.snap.pay(data.snap_token, {
                                    onSuccess: go,
                                    onPending: go,
                                    onError: go,
                                    onClose: () => { this.loading = false; this.error = 'Popup ditutup. Kamu bisa melanjutkan pembayaran kapan saja.'; },
                                });
                            } catch (e) {
                                this.loading = false;
                                this.error = e.message;
                            }
                        },
                    };
                }
            </script>
        @endpush
    @endif
</x-app-layout>
