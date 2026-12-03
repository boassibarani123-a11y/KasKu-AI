@php
    $state = match ($order->status) {
        'paid' => 'success',
        'pending' => 'pending',
        default => 'failed',
    };
    $methods = [
        'qris' => 'QRIS', 'gopay' => 'GoPay', 'shopeepay' => 'ShopeePay', 'bank_transfer' => 'Transfer bank (VA)',
        'echannel' => 'Mandiri Bill', 'credit_card' => 'Kartu kredit', 'cstore' => 'Gerai retail',
    ];
@endphp
<x-app-layout title="Status pembayaran">
    <div class="max-w-md w-full mx-auto flex flex-col gap-lg">
        @if ($state === 'success')
            <section class="card p-2xl flex flex-col items-center text-center gap-lg">
                <span class="w-16 h-16 rounded-full bg-income-soft text-income inline-flex items-center justify-center">
                    <x-icon name="check_circle" fill class="text-[32px]" />
                </span>
                <div class="flex flex-col gap-xs">
                    <h2 class="text-headline-md text-on-surface">Pembayaran berhasil</h2>
                    <p class="text-body-md text-muted">Akses seumur hidup KasKu AI sudah aktif. Terima kasih sudah mendukung kami!</p>
                </div>
                <dl class="w-full bg-background border border-border rounded-md p-md flex flex-col gap-xs text-left text-label-sm">
                    <div class="flex justify-between"><dt class="text-muted">Paket</dt><dd class="text-on-surface">Akses seumur hidup</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Metode</dt><dd class="text-on-surface">{{ $methods[$order->payment_type] ?? ($order->payment_type ?: '-') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Total bayar</dt><dd class="text-on-surface amount">{{ rupiah($order->amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Kode order</dt><dd class="text-on-surface">{{ $order->order_code }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Dibayar</dt><dd class="text-on-surface">{{ $order->paid_at?->translatedFormat('j M Y, H:i') }}</dd></div>
                </dl>
                <a href="{{ route('dashboard') }}" class="btn-primary w-full">Masuk ke beranda</a>
            </section>
        @elseif ($state === 'pending')
            <section class="card p-2xl flex flex-col items-center text-center gap-lg"
                     x-data="paymentPoll(@js(route('payments.status', $order)))" x-init="start()">
                <span class="w-16 h-16 rounded-full bg-primary-soft text-primary inline-flex items-center justify-center">
                    <x-icon name="schedule" class="text-[32px]" />
                </span>
                <div class="flex flex-col gap-xs">
                    <h2 class="text-headline-md text-on-surface">Menunggu pembayaran</h2>
                    <p class="text-body-md text-muted">
                        Selesaikan pembayaran sebesar <strong class="amount text-on-surface">{{ rupiah($order->amount) }}</strong>
                        @if ($order->expires_at) sebelum {{ $order->expires_at->translatedFormat('j M Y, H:i') }}@endif.
                        Halaman ini diperbarui otomatis setelah pembayaran kami terima.
                    </p>
                </div>
                <div class="w-full flex flex-col gap-sm">
                    <form method="POST" action="{{ route('payments.refresh', $order) }}">
                        @csrf
                        <button type="submit" class="btn-primary w-full">Cek status pembayaran</button>
                    </form>
                    <a href="{{ route('upgrade') }}" class="btn-secondary w-full">Lanjutkan / ganti metode bayar</a>
                </div>
                <p class="text-label-sm text-muted">Kode order: {{ $order->order_code }}</p>
            </section>
        @else
            <section class="card p-2xl flex flex-col items-center text-center gap-lg">
                <span class="w-16 h-16 rounded-full bg-expense-soft text-expense inline-flex items-center justify-center">
                    <x-icon name="error" class="text-[32px]" />
                </span>
                <div class="flex flex-col gap-xs">
                    <h2 class="text-headline-md text-on-surface">Pembayaran gagal diproses</h2>
                    <p class="text-body-md text-muted">
                        {{ $order->status === 'expired' ? 'Waktu pembayaran habis.' : 'Transaksi ditolak atau dibatalkan.' }}
                        Tidak ada dana yang terpotong untuk order ini.
                    </p>
                </div>
                <div class="w-full flex flex-col gap-sm">
                    <a href="{{ route('upgrade') }}" class="btn-primary w-full">Coba bayar lagi</a>
                    <a href="{{ route('dashboard') }}" class="btn-secondary w-full">Kembali ke beranda</a>
                </div>
            </section>
        @endif
    </div>

    @if ($state === 'pending')
        @push('scripts')
            <script>
                function paymentPoll(url) {
                    return {
                        tries: 0,
                        start() {
                            const tick = async () => {
                                if (this.tries++ > 60 || document.hidden) return setTimeout(tick, 10000);
                                try {
                                    const res = await fetch(url, { headers: { Accept: 'application/json' } });
                                    const data = await res.json();
                                    if (data.status && data.status !== 'pending') return window.location.reload();
                                } catch (e) {}
                                setTimeout(tick, 5000);
                            };
                            setTimeout(tick, 5000);
                        },
                    };
                }
            </script>
        @endpush
    @endif
</x-app-layout>
