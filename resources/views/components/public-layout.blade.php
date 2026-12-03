{{-- Layout halaman publik (landing, legal, offline). --}}
@props(['title' => null, 'description' => null, 'static' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('partials.head', ['title' => $title])
    <meta name="description" content="{{ $description ?? 'KasKu AI: catat pemasukan dan pengeluaran harian, scan struk, kategori otomatis, dan tanya AI. Sekali bayar, pakai selamanya.' }}">
</head>
<body class="min-h-screen flex flex-col">
<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 btn-primary z-50">Lewati ke konten</a>
<header class="sticky top-0 z-30 bg-background/95 backdrop-blur border-b border-border">
    <div class="max-w-5xl mx-auto px-lg py-md flex items-center justify-between gap-md">
        <a href="{{ route('home') }}" class="inline-flex items-center min-h-[44px] rounded-md"><x-brand /></a>
        <nav class="hidden md:flex items-center gap-2xl" aria-label="Navigasi landing">
            <a href="{{ route('home') }}#fitur" class="text-label-lg text-muted hover:text-on-surface min-h-[44px] inline-flex items-center">Fitur</a>
            <a href="{{ route('home') }}#cara-kerja" class="text-label-lg text-muted hover:text-on-surface min-h-[44px] inline-flex items-center">Cara kerja</a>
            <a href="{{ route('home') }}#harga" class="text-label-lg text-muted hover:text-on-surface min-h-[44px] inline-flex items-center">Harga</a>
            <a href="{{ route('home') }}#faq" class="text-label-lg text-muted hover:text-on-surface min-h-[44px] inline-flex items-center">FAQ</a>
        </nav>
        <div class="flex items-center gap-sm">
            @if ($static)
                <a href="{{ route('dashboard') }}" class="btn-primary">Buka aplikasi</a>
            @elseauth
                <a href="{{ route('dashboard') }}" class="btn-primary">Buka aplikasi</a>
            @else
                <a href="{{ route('login') }}" class="hidden sm:inline-flex btn-secondary">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary">Coba gratis {{ config('billing.trial_days') }} hari</a>
            @endif
        </div>
    </div>
</header>

<main id="konten" class="flex-1">
    {{ $slot }}
</main>

<footer class="border-t border-border bg-surface">
    <div class="max-w-5xl mx-auto px-lg py-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-md">
        <div class="flex flex-wrap items-center gap-sm">
            <span class="text-title-md text-on-surface">KasKu AI</span>
            <span class="text-body-md text-muted">· Catat uang lebih tenang.</span>
        </div>
        <nav class="flex flex-wrap items-center gap-lg" aria-label="Tautan legal">
            <a href="{{ route('legal.privacy') }}" class="text-label-md text-muted hover:text-on-surface min-h-[44px] inline-flex items-center">Kebijakan Privasi</a>
            <a href="{{ route('legal.terms') }}" class="text-label-md text-muted hover:text-on-surface min-h-[44px] inline-flex items-center">Syarat Layanan</a>
            <a href="{{ route('legal.refund') }}" class="text-label-md text-muted hover:text-on-surface min-h-[44px] inline-flex items-center">Kebijakan Refund</a>
        </nav>
    </div>
</footer>
@stack('scripts')
</body>
</html>
