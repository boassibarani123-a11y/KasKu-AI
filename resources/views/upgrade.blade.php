<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Upgrade ke seumur hidup</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @if ($user->hasLifetime())
                    <p class="text-teal-700 font-semibold">Kamu sudah punya lisensi seumur hidup. Terima kasih!</p>
                    <a href="{{ route('dashboard') }}" class="text-violet-700 underline">Kembali ke beranda</a>
                @else
                    @unless ($user->onTrial())
                        <div class="rounded-md bg-amber-50 border border-amber-200 p-3 text-amber-900 text-sm">
                            Masa trial kamu sudah berakhir. Datamu tetap aman dan bisa diakses lagi setelah upgrade.
                        </div>
                    @endunless

                    <p class="text-gray-700">Sekali bayar, pakai selama layanan KasKu AI beroperasi.</p>
                    <p class="text-3xl font-extrabold tabular-nums">{{ \App\Support\Money::rupiah($price) }}</p>

                    <button type="button" disabled
                        class="w-full rounded-md bg-violet-600 px-4 py-3 text-white font-semibold opacity-60 cursor-not-allowed">
                        Bayar (segera tersedia)
                    </button>
                    <p class="text-xs text-gray-500">Pembayaran via Midtrans akan diaktifkan di tahap berikutnya.</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
