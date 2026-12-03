{{-- Halaman fallback PWA: di-precache service worker, tanpa data user dari server. --}}
<x-public-layout title="Offline" :static="true">
    <section class="max-w-md mx-auto px-lg py-3xl flex flex-col gap-lg" x-data="offlineEntry">
        <div class="card p-2xl flex flex-col items-center text-center gap-md">
            <span class="w-14 h-14 rounded-full bg-surface-subtle inline-flex items-center justify-center"><x-icon name="cloud_off" class="text-[28px] text-muted" /></span>
            <h1 class="text-headline-md text-on-surface">Kamu sedang offline</h1>
            <p class="text-body-md text-muted">Halaman ini butuh koneksi. Kamu tetap bisa mencatat transaksi cepat di bawah; datanya disimpan di perangkat ini dan dikirim saat online.</p>
            <button type="button" class="btn-secondary" @click="location.reload()"><x-icon name="refresh" class="text-[18px]" />Coba lagi</button>
        </div>

        <form class="card p-xl flex flex-col gap-md" @submit.prevent="save()" x-show="hasUser">
            <h2 class="text-title-lg text-on-surface">Catat cepat (offline)</h2>
            <div class="grid grid-cols-2 gap-xs bg-surface-subtle p-xs rounded-md border border-border neu-inset">
                <button type="button" @click="form.type = 'expense'" class="min-h-[44px] rounded-sm text-label-md font-semibold" :class="form.type === 'expense' ? 'bg-surface text-expense border border-border neu-raised' : 'text-on-surface-subtle'">Pengeluaran</button>
                <button type="button" @click="form.type = 'income'" class="min-h-[44px] rounded-sm text-label-md font-semibold" :class="form.type === 'income' ? 'bg-surface text-income border border-border neu-raised' : 'text-on-surface-subtle'">Pemasukan</button>
            </div>
            <div class="flex flex-col gap-xs">
                <label for="off-amount" class="field-label">Nominal</label>
                <input id="off-amount" x-model="form.amount" @input="formatAmount()" inputmode="numeric" placeholder="0" class="field amount text-metric-md">
            </div>
            <div class="flex flex-col gap-xs">
                <label for="off-note" class="field-label">Catatan</label>
                <input id="off-note" x-model="form.note" maxlength="255" placeholder="Contoh: Warteg" class="field">
            </div>
            <div class="grid grid-cols-2 gap-md">
                <div class="flex flex-col gap-xs">
                    <label for="off-date" class="field-label">Tanggal</label>
                    <input id="off-date" type="date" x-model="form.transaction_date" :max="today" class="field px-md">
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="off-wallet" class="field-label">Dompet</label>
                    <input id="off-wallet" x-model="form.wallet" maxlength="50" class="field px-md">
                </div>
            </div>
            <p x-show="error" x-text="error" class="field-error" role="alert"></p>
            <p x-show="message" x-text="message" class="text-label-md text-on-income-soft" role="status"></p>
            <button type="submit" class="btn-primary w-full">Simpan di perangkat</button>
            <p class="text-label-sm text-muted">Kategori akan ditentukan otomatis saat sinkron. Kamu bisa mengubahnya nanti.</p>
        </form>
        <p x-show="!hasUser" class="text-body-md text-muted text-center">Masuk ke aplikasi saat online minimal sekali agar bisa mencatat offline di perangkat ini.</p>

        <div x-show="items.length" class="card p-lg flex flex-col gap-sm">
            <h2 class="text-title-md text-on-surface" x-text="items.length + ' transaksi menunggu sinkron'"></h2>
            <ul class="divide-y divide-border">
                <template x-for="i in items" :key="i.client_ref">
                    <li class="py-sm flex items-center justify-between gap-sm text-body-md">
                        <span class="truncate" x-text="(i.note || (i.type === 'income' ? 'Pemasukan' : 'Pengeluaran')) + ' · ' + i.transaction_date"></span>
                        <span class="amount shrink-0" :class="i.type === 'income' ? 'text-on-income-soft' : 'text-expense'" x-text="(i.type === 'income' ? '+' : '-') + rp(i.amount)"></span>
                    </li>
                </template>
            </ul>
        </div>
    </section>
</x-public-layout>
