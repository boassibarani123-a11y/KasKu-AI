@php($user = auth()->user())
<x-app-layout title="Lainnya">
    <div class="max-w-3xl w-full mx-auto flex flex-col gap-lg">
        <section class="card flex items-center justify-between gap-md">
            <div class="flex items-center gap-md min-w-0">
                <span class="w-12 h-12 rounded-full bg-primary-soft text-on-primary-soft text-title-lg inline-flex items-center justify-center shrink-0">
                    {{ str($user->name)->explode(' ')->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->join('') }}
                </span>
                <div class="min-w-0">
                    <h2 class="text-title-lg text-on-surface truncate">{{ $user->name }}</h2>
                    <p class="text-body-md text-muted truncate">{{ $user->email }}</p>
                </div>
            </div>
            <a href="{{ route('upgrade') }}" class="min-h-[44px] px-md rounded-md bg-primary-soft text-on-primary-soft text-label-sm font-semibold inline-flex items-center shrink-0">
                @if ($user->hasLifetime()) Seumur hidup @elseif ($user->onTrial()) Trial · {{ max(1, (int) ceil(now()->diffInHours($user->trial_ends_at) / 24)) }} hari @else Trial berakhir @endif
            </a>
        </section>

        <x-menu-list>
            <x-menu-item :href="route('wallets.index')" icon="account_balance_wallet" label="Dompet & saldo" sub="Saldo per dompet dan transfer antar-dompet" />
            <x-menu-item :href="route('budgets.index')" icon="savings" label="Anggaran bulanan" />
            <x-menu-item :href="route('goals.index')" icon="flag" label="Target tabungan" />
            <x-menu-item :href="route('recurring.index')" icon="event_repeat" label="Transaksi rutin" sub="Kos, langganan, gaji dicatat otomatis" />
            <x-menu-item :href="route('reports.index')" icon="bar_chart" label="Laporan & export CSV/PDF" />
        </x-menu-list>

        <x-menu-list title="Workspace & kategori">
            <x-menu-item href="#" icon="folder_open" label="Nama workspace" :sub="$user->currentWorkspace?->name" disabled />
            <x-menu-item :href="route('categories.index')" icon="category" label="Kelola kategori" />
        </x-menu-list>

        <x-menu-list title="Sumber data">
            <x-menu-item :href="route('transactions.create')" icon="edit_note" label="Catat manual" />
            <x-menu-item :href="route('imports.create')" icon="upload_file" label="Impor CSV" />
            <x-menu-item href="#" icon="account_balance" label="Hubungkan bank" badge="Segera hadir" disabled />
        </x-menu-list>

        <x-menu-list title="Akun">
            <x-menu-item :href="route('profile.edit')" icon="person" label="Profil & keamanan" />
            <x-menu-item :href="route('settings.index')" icon="settings" label="Pengaturan" sub="Pengingat harian & mode gelap" />
            <x-menu-item :href="route('upgrade')" icon="workspace_premium" label="Lisensi seumur hidup" />
        </x-menu-list>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn w-full bg-surface border border-border text-expense hover:bg-expense-soft">
                <x-icon name="logout" class="text-[20px]" />Keluar dari akun
            </button>
        </form>
    </div>
</x-app-layout>
