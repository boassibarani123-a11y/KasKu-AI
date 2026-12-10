@php
    $nav = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'home', 'label' => 'Beranda'],
        ['route' => 'transactions.index', 'match' => 'transactions.*', 'icon' => 'receipt_long', 'label' => 'Transaksi'],
        ['route' => 'assistant', 'match' => 'assistant', 'icon' => 'auto_awesome', 'label' => 'Asisten AI', 'ai' => true],
        ['route' => 'more', 'match' => ['more', 'budgets.*', 'categories.*', 'profile.*', 'admin.*', 'reports.*', 'imports.*', 'wallets.*', 'recurring.*', 'goals.*', 'settings.*'], 'icon' => 'grid_view', 'label' => 'Lainnya'],
    ];
    $workspaceName = auth()->user()?->currentWorkspace?->name;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ?? null, 'splash' => true])
    <meta name="kasku-user" content="{{ auth()->id() }}">
    <meta name="kasku-sync-url" content="{{ route('transactions.sync') }}">
</head>
<body class="min-h-screen">
@include('partials.splash')
<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 btn-primary z-50">Lewati ke konten</a>
<div class="min-h-screen flex">
    {{-- Sidebar desktop (240px) --}}
    <aside class="hidden lg:flex lg:flex-col lg:w-[240px] lg:fixed lg:inset-y-0 lg:left-0 bg-surface border-r border-border p-lg justify-between z-30">
        <div class="flex flex-col gap-2xl">
            <a href="{{ route('dashboard') }}" class="px-sm"><x-brand /></a>
            <nav class="flex flex-col gap-xs" aria-label="Navigasi utama">
                @foreach ($nav as $i => $item)
                    @php($active = request()->routeIs(...(array) $item['match']))
                    <a href="{{ route($item['route']) }}" @if($active) aria-current="page" @endif
                       class="min-h-[44px] px-md rounded-md text-label-lg font-semibold flex items-center gap-md transition
                              {{ $active ? 'bg-primary-soft text-on-primary-soft' : 'text-muted hover:bg-surface-subtle hover:text-on-surface' }}">
                        <x-icon :name="$item['icon']" :fill="$active || ($item['ai'] ?? false)" class="text-[20px] {{ ($item['ai'] ?? false) ? 'text-ai-accent' : '' }}" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                    @if ($i === 1)
                        <a href="{{ route('transactions.create') }}" class="min-h-[44px] px-md my-xs rounded-md bg-primary text-on-primary text-label-lg font-semibold flex items-center gap-md hover:opacity-95">
                            <x-icon name="add" class="text-[20px]" /><span>Catat transaksi</span>
                        </a>
                    @endif
                @endforeach
            </nav>
        </div>
        @if ($workspaceName)
            <div class="p-md rounded-lg bg-surface-subtle border border-border flex flex-col gap-xs neu-inset">
                <span class="text-label-sm text-on-surface-subtle">Workspace aktif</span>
                <span class="text-title-md text-on-surface truncate">{{ $workspaceName }}</span>
            </div>
        @endif
    </aside>

    <div class="flex-1 lg:pl-[240px] flex flex-col min-h-screen min-w-0">
        <header class="sticky top-0 z-20 bg-background/95 backdrop-blur border-b border-border">
            <div class="max-w-5xl mx-auto px-lg py-md flex items-center justify-between gap-md min-h-[64px]">
                <a href="{{ route('dashboard') }}" class="lg:hidden"><x-brand /></a>
                <h1 class="hidden lg:block text-headline-md text-on-background">{{ $header ?? $title ?? '' }}</h1>
                <div class="flex items-center gap-sm">
                    {{ $actions ?? '' }}
                    @if ($workspaceName)
                        <span class="hidden sm:inline-flex px-md py-xs rounded-full bg-surface border border-border text-label-sm text-on-surface">{{ $workspaceName }}</span>
                    @endif
                </div>
            </div>
        </header>

        <main id="konten" class="max-w-5xl w-full mx-auto px-lg py-lg pb-[100px] lg:pb-3xl flex flex-col gap-lg">
            <h1 class="lg:hidden text-headline-lg-mobile text-on-background">{{ $header ?? $title ?? '' }}</h1>
            <x-flash />
            <x-offline-status />
            {{ $slot }}
        </main>
    </div>
</div>

{{-- Tab bar bawah (mobile) --}}
<nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-surface border-t border-border px-xs pt-xs pb-[max(4px,env(safe-area-inset-bottom))] grid grid-cols-5 items-center neu-raised" aria-label="Navigasi bawah">
    @foreach ($nav as $i => $item)
        @php($active = request()->routeIs(...(array) $item['match']))
        <a href="{{ route($item['route']) }}" @if($active) aria-current="page" @endif
           class="min-h-[44px] flex flex-col items-center justify-center gap-0.5 {{ $active ? 'text-primary' : 'text-muted' }}">
            <x-icon :name="$item['icon']" :fill="$active || ($item['ai'] ?? false)" class="text-[22px] {{ ($item['ai'] ?? false) ? 'text-ai-accent' : '' }}" />
            <span class="text-label-sm">{{ $item['label'] }}</span>
        </a>
        @if ($i === 1)
            <div class="flex items-center justify-center">
                <a href="{{ route('scans.create') }}" aria-label="Scan struk" title="Scan struk" class="w-12 h-12 rounded-full bg-primary text-on-primary inline-flex items-center justify-center">
                    <x-icon name="document_scanner" class="text-[24px]" />
                </a>
            </div>
        @endif
    @endforeach
</nav>
@stack('scripts')
@include('partials.install-sheet')
</body>
</html>
