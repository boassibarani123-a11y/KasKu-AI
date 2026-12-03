@php
    $editing = $transaction->exists;
    $state = [
        'type' => old('type', $transaction->type ?? 'expense'),
        'amount' => (string) old('amount', $transaction->amount ?? ''),
        'category_id' => (string) old('category_id', $transaction->category_id ?? ''),
    ];
    $cats = $categories->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name, 'type' => $c->type, 'icon' => $c->icon])->values();
@endphp
<x-app-layout :title="$editing ? 'Edit transaksi' : 'Catat transaksi'">
    <section class="card w-full md:max-w-lg mx-auto p-xl md:p-2xl flex flex-col gap-lg"
             x-data="transactionForm(@js($state), @js($cats), @js(route('ai.suggest-category')))">
        <header class="flex items-center justify-between gap-md">
            <h2 class="text-headline-md text-on-surface">{{ $editing ? 'Edit transaksi' : 'Catat transaksi' }}</h2>
            <a href="{{ route('transactions.index') }}" aria-label="Tutup" class="btn-icon border border-border">
                <x-icon name="close" class="text-[20px]" />
            </a>
        </header>

        <form method="POST" action="{{ $editing ? route('transactions.update', $transaction) : route('transactions.store') }}" class="flex flex-col gap-md" novalidate
              @if (! $editing) @submit="queueIfOffline($event)" @endif>
            @csrf
            @if ($editing) @method('PUT') @endif
            <input type="hidden" name="type" :value="type">

            {{-- Toggle Pengeluaran / Pemasukan --}}
            <div class="grid grid-cols-2 gap-xs bg-surface-subtle p-xs rounded-md border border-border neu-inset" role="radiogroup" aria-label="Tipe transaksi">
                <button type="button" role="radio" :aria-checked="type === 'expense'" @click="setType('expense')"
                        class="min-h-[44px] rounded-sm font-semibold text-label-md transition"
                        :class="type === 'expense' ? 'bg-surface text-expense border border-border neu-raised' : 'text-on-surface-subtle'">Pengeluaran</button>
                <button type="button" role="radio" :aria-checked="type === 'income'" @click="setType('income')"
                        class="min-h-[44px] rounded-sm font-semibold text-label-md transition"
                        :class="type === 'income' ? 'bg-surface text-income border border-border neu-raised' : 'text-on-surface-subtle'">Pemasukan</button>
            </div>
            <x-input-error :messages="$errors->get('type')" />

            {{-- Nominal --}}
            <div class="flex flex-col gap-xs">
                <label for="amount" class="field-label">Nominal</label>
                <div class="relative flex items-center">
                    <span class="absolute left-lg text-title-lg text-muted">Rp</span>
                    <input id="amount" name="amount" type="text" inputmode="numeric" autocomplete="off" required
                           x-model="amountDisplay" @input="formatAmount()" placeholder="0"
                           class="field min-h-[56px] pl-[52px] text-metric-lg amount @error('amount') border-expense @enderror">
                </div>
                <x-input-error :messages="$errors->get('amount')" />
            </div>

            {{-- Catatan --}}
            <div class="flex flex-col gap-xs">
                <label for="note" class="field-label">Catatan atau nama tempat</label>
                <input id="note" name="note" type="text" maxlength="255" value="{{ old('note', $transaction->note) }}"
                       placeholder="Contoh: Warteg, Gojek, Indomaret..." class="field" @blur="suggest($event.target.value)">
                <x-input-error :messages="$errors->get('note')" />
            </div>

            {{-- Kategori --}}
            <fieldset class="flex flex-col gap-xs">
                <legend class="field-label mb-xs">Kategori</legend>
                <input type="hidden" name="category_id" :value="categoryId">
                <button type="button" x-show="suggestion && suggestion.category_id !== categoryId" x-cloak @click="categoryId = suggestion.category_id; suggestion = null"
                        class="self-start inline-flex items-center gap-xs rounded-full bg-ai-surface border border-ai-border text-on-ai-surface text-label-md px-md py-xs">
                    <x-icon name="auto_awesome" fill class="text-[16px] text-ai-accent" />
                    <span>Saran: <strong x-text="suggestion?.name"></strong> — pakai</span>
                </button>
                <div class="flex flex-wrap gap-xs">
                    <template x-for="cat in filtered" :key="cat.id">
                        <button type="button" @click="categoryId = cat.id" :aria-pressed="categoryId === cat.id"
                                class="chip px-md" :class="categoryId === cat.id ? 'chip-active' : ''">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-text="cat.icon || 'label'"></span>
                            <span x-text="cat.name"></span>
                        </button>
                    </template>
                    <a href="{{ route('categories.index') }}" class="chip px-md text-muted"><x-icon name="add" class="text-[18px]" />Kategori</a>
                </div>
                <x-input-error :messages="$errors->get('category_id')" />
            </fieldset>

            {{-- Tanggal & Dompet --}}
            <div class="grid grid-cols-2 gap-md">
                <div class="flex flex-col gap-xs">
                    <label for="transaction_date" class="field-label">Tanggal</label>
                    <input id="transaction_date" name="transaction_date" type="date" required
                           value="{{ old('transaction_date', $transaction->transaction_date?->toDateString()) }}" class="field px-md">
                    <x-input-error :messages="$errors->get('transaction_date')" />
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="wallet" class="field-label">Dompet</label>
                    <input id="wallet" name="wallet" type="text" list="wallet-options" maxlength="50" required
                           value="{{ old('wallet', $transaction->wallet ?? 'Tunai') }}" class="field px-md">
                    <datalist id="wallet-options">
                        @foreach (\App\Models\Wallet::suggestions() as $wallet)
                            <option value="{{ $wallet }}">
                        @endforeach
                    </datalist>
                    <x-input-error :messages="$errors->get('wallet')" />
                </div>
            </div>

            <p x-show="offlineMessage" x-cloak x-text="offlineMessage" class="rounded-md bg-primary-soft text-on-primary-soft text-label-md px-md py-sm" role="status"></p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-sm pt-sm">
                @if ($editing)
                    <a href="{{ route('transactions.index') }}" class="btn-secondary">Batal</a>
                @else
                    <a href="{{ route('scans.create') }}" class="btn-secondary">
                        <x-icon name="document_scanner" class="text-[20px] text-primary" />Scan struk
                    </a>
                @endif
                <button type="submit" class="btn-primary">{{ $editing ? 'Simpan perubahan' : 'Simpan' }}</button>
            </div>
        </form>
    </section>

    @push('scripts')
        <script>
            function transactionForm(state, categories, suggestUrl) {
                const fmt = (v) => (v ? Number(v).toLocaleString('id-ID') : '');
                return {
                    type: state.type,
                    categoryId: state.category_id,
                    amountDisplay: fmt(String(state.amount).replace(/\D/g, '')),
                    categories,
                    suggestion: null,
                    offlineMessage: '',
                    queueIfOffline(e) {
                        if (navigator.onLine || !window.KasKuOffline) return;
                        e.preventDefault();
                        const f = new FormData(e.target);
                        if (!String(f.get('amount') || '').replace(/\D/g, '')) { this.offlineMessage = 'Isi nominal dulu.'; return; }
                        try {
                            window.KasKuOffline.queueTransaction(Object.fromEntries(f.entries()));
                            this.offlineMessage = 'Kamu offline. Transaksi disimpan di perangkat dan akan dikirim otomatis saat online.';
                            this.amountDisplay = '';
                            e.target.querySelector('#note').value = '';
                        } catch (err) { this.offlineMessage = err.message; }
                    },
                    async suggest(note) {
                        this.suggestion = null;
                        if (!note || note.trim().length < 2) return;
                        try {
                            const res = await fetch(suggestUrl + '?' + new URLSearchParams({ note, type: this.type }), { headers: { Accept: 'application/json' } });
                            if (!res.ok) return;
                            const data = await res.json();
                            if (!data.suggestion) return;
                            if (!this.categoryId) { this.categoryId = data.suggestion.category_id; return; }
                            this.suggestion = data.suggestion;
                        } catch (e) {}
                    },
                    get filtered() { return this.categories.filter((c) => c.type === this.type); },
                    setType(t) {
                        this.type = t;
                        if (!this.filtered.some((c) => c.id === this.categoryId)) this.categoryId = '';
                    },
                    formatAmount() { this.amountDisplay = fmt(this.amountDisplay.replace(/\D/g, '').slice(0, 12)); },
                };
            }
        </script>
    @endpush
</x-app-layout>
