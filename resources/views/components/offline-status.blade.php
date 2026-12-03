{{-- Status PWA: offline, antrean transaksi offline, dan hasil sinkron. --}}
<div x-data x-cloak class="flex flex-col gap-xs" aria-live="polite">
    <div x-show="!$store.offline.online" class="rounded-lg border border-border bg-surface-subtle px-lg py-md flex items-center gap-sm text-label-md text-on-surface">
        <x-icon name="cloud_off" class="text-[20px] text-muted" />
        Kamu sedang offline. Transaksi baru disimpan di perangkat dan dikirim saat online.
    </div>
    <div x-show="$store.offline.online && $store.offline.pending > 0" class="rounded-lg border border-primary/30 bg-primary-soft px-lg py-md flex items-center justify-between gap-sm text-label-md text-on-primary-soft">
        <span class="flex items-center gap-sm"><x-icon name="sync" class="text-[20px]" /><span x-text="$store.offline.pending + ' transaksi offline menunggu sinkron.'"></span></span>
        <button type="button" class="underline" @click="$store.offline.sync()">Sinkron sekarang</button>
    </div>
    <div x-show="$store.offline.justSynced > 0" class="rounded-lg border border-income/40 bg-income-soft px-lg py-md flex items-center gap-sm text-label-md text-on-income-soft">
        <x-icon name="cloud_done" class="text-[20px]" />
        <span x-text="$store.offline.justSynced + ' transaksi offline berhasil disinkronkan. Muat ulang untuk melihatnya.'"></span>
    </div>
    <div x-show="$store.offline.failed > 0" class="rounded-lg border border-expense/40 bg-expense-soft px-lg py-md flex items-center justify-between gap-sm text-label-md text-on-expense-soft">
        <span class="flex items-center gap-sm"><x-icon name="error" class="text-[20px]" /><span x-text="$store.offline.failed + ' transaksi offline ditolak server (data tidak valid).'"></span></span>
        <button type="button" class="underline" @click="if (confirm('Buang transaksi offline yang ditolak? Data ini hanya ada di perangkat ini.')) $store.offline.discardFailed()">Buang</button>
    </div>
</div>
