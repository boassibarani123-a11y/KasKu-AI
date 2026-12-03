{{-- Kerangka halaman legal: selalu menampilkan penanda DRAF. --}}
@props(['title', 'updated' => '3 Desember 2026'])
<x-public-layout :title="$title">
    <article class="max-w-3xl mx-auto px-lg py-3xl flex flex-col gap-xl">
        <div class="rounded-lg border-2 border-dashed border-expense bg-expense-soft p-lg flex items-start gap-sm" role="note">
            <x-icon name="gavel" class="text-[22px] text-expense shrink-0" />
            <div class="flex flex-col gap-xs text-on-expense-soft">
                <strong class="text-title-md">DRAF — perlu ditinjau manusia sebelum dipakai</strong>
                <p class="text-body-md">Teks ini dibuat sebagai draf awal dan <strong>belum ditinjau oleh ahli hukum</strong>. Bagian bertanda [ … ] harus diisi atau diputuskan pemilik layanan. Jangan anggap sebagai nasihat hukum.</p>
            </div>
        </div>

        <header class="flex flex-col gap-xs">
            <h1 class="text-headline-lg-mobile lg:text-headline-lg text-on-background">{{ $title }}</h1>
            <p class="text-label-md text-muted">Terakhir diperbarui (draf): {{ $updated }}</p>
        </header>

        <div class="legal-prose flex flex-col gap-lg text-body-md text-on-surface">
            {{ $slot }}
        </div>
    </article>
</x-public-layout>
