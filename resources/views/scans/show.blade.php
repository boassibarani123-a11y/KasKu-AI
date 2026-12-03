@php
    $r = $scan->result ?? [];
    $fromAi = ($r['source'] ?? null) === 'ai';
@endphp
<x-app-layout title="Hasil scan struk">
    <x-slot name="actions">
        <a href="{{ route('scans.create') }}" class="btn-secondary text-label-md">Foto ulang</a>
    </x-slot>

    <div class="max-w-3xl w-full mx-auto flex flex-col gap-lg">
        @if (! $scan->isFinished())
            <section class="card flex flex-col items-center text-center gap-md p-3xl" x-data="scanPoll(@js(route('scans.status', $scan)))" x-init="start()">
                <span class="w-14 h-14 rounded-full bg-ai-surface text-ai-accent inline-flex items-center justify-center animate-pulse">
                    <x-icon name="auto_awesome" fill class="text-[28px]" />
                </span>
                <h2 class="text-headline-md text-on-surface">Sedang membaca struk…</h2>
                <p class="text-body-md text-muted">Biasanya beberapa detik. Halaman ini akan terbuka otomatis.</p>
            </section>
        @elseif ($scan->status === 'failed')
            <section class="card flex flex-col items-center text-center gap-md p-3xl">
                <x-icon name="error" class="text-[36px] text-expense" />
                <h2 class="text-headline-md text-on-surface">Struk belum bisa dibaca</h2>
                <p class="text-body-md text-muted">{{ $scan->error }}</p>
                <div class="flex flex-wrap justify-center gap-sm">
                    <a href="{{ route('scans.create') }}" class="btn-primary">Foto ulang</a>
                    <a href="{{ route('transactions.create') }}" class="btn-secondary">Isi manual</a>
                </div>
            </section>
        @else
            <div class="bg-ai-surface border border-ai-border rounded-lg p-md flex items-center gap-sm" role="note">
                <x-icon name="auto_awesome" fill class="text-[20px] text-ai-accent shrink-0" />
                <span class="text-label-md text-on-ai-surface">
                    {{ $fromAi ? 'Dibaca AI' : 'Dibaca otomatis' }}, periksa dulu sebelum disimpan agar nominal dan kategorinya pas.
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-lg items-start">
                <div class="md:col-span-5 card p-md flex flex-col gap-sm">
                    <span class="text-label-sm text-muted">Pratinjau foto struk</span>
                    @if ($scan->image_path)
                        <img src="{{ route('scans.image', $scan) }}" alt="Foto struk" class="w-full rounded-md object-contain max-h-[480px] bg-surface-subtle">
                    @endif
                </div>

                <form method="POST" action="{{ route('transactions.store') }}" class="md:col-span-7 card flex flex-col gap-md"
                      x-data="{ amount: '{{ isset($r['total']) ? number_format($r['total'], 0, ',', '.') : '' }}' }">
                    @csrf
                    <input type="hidden" name="receipt_scan_id" value="{{ $scan->id }}">
                    <input type="hidden" name="type" value="expense">

                    <div class="flex flex-col gap-xs">
                        <label for="note" class="field-label">Merchant / toko</label>
                        <input id="note" name="note" maxlength="255" value="{{ old('note', $r['merchant'] ?? '') }}" class="field" placeholder="Nama toko">
                        <x-input-error :messages="$errors->get('note')" />
                    </div>

                    <div class="flex flex-col gap-xs">
                        <label for="amount" class="field-label">Total belanja</label>
                        <div class="relative flex items-center">
                            <span class="absolute left-lg text-title-md text-muted">Rp</span>
                            <input id="amount" name="amount" inputmode="numeric" required x-model="amount"
                                   @input="amount = amount.replace(/\D/g, '') ? Number(amount.replace(/\D/g, '').slice(0, 12)).toLocaleString('id-ID') : ''"
                                   class="field min-h-[48px] pl-[48px] text-metric-md amount @error('amount') border-expense @enderror">
                        </div>
                        @if (empty($r['total']))<p class="text-label-sm text-on-ai-surface">Total tidak terbaca, isi manual ya.</p>@endif
                        <x-input-error :messages="$errors->get('amount')" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
                        <div class="flex flex-col gap-xs">
                            <label for="transaction_date" class="field-label">Tanggal</label>
                            <input id="transaction_date" name="transaction_date" type="date" required
                                   value="{{ old('transaction_date', $r['date'] ?? now()->toDateString()) }}" class="field px-md">
                            <x-input-error :messages="$errors->get('transaction_date')" />
                        </div>
                        <div class="flex flex-col gap-xs">
                            <label for="category_id" class="field-label">Kategori</label>
                            <select id="category_id" name="category_id" class="field px-md">
                                <option value="">Pilih otomatis</option>
                                @foreach ($categories as $c)
                                    <option value="{{ $c->id }}" @selected(old('category_id', $r['category_id'] ?? null) == $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col gap-xs">
                        <label for="wallet" class="field-label">Dompet</label>
                        <input id="wallet" name="wallet" list="wallet-options" maxlength="50" required value="{{ old('wallet', 'Tunai') }}" class="field">
                        <datalist id="wallet-options">
                            @foreach (\App\Models\Wallet::suggestions() as $w)<option value="{{ $w }}">@endforeach
                        </datalist>
                    </div>
                    <x-input-error :messages="$errors->get('receipt_scan_id')" />

                    <button type="submit" class="btn-primary w-full mt-xs">Simpan transaksi</button>
                </form>
            </div>
        @endif
    </div>

    @unless ($scan->isFinished())
        @push('scripts')
            <script>
                function scanPoll(url) {
                    return {
                        start() {
                            let n = 0;
                            const tick = async () => {
                                try {
                                    const res = await fetch(url, { headers: { Accept: 'application/json' } });
                                    const data = await res.json();
                                    if (['done', 'failed'].includes(data.status)) return window.location.reload();
                                } catch (e) {}
                                if (++n < 120) setTimeout(tick, 2000);
                            };
                            setTimeout(tick, 1500);
                        },
                    };
                }
            </script>
        @endpush
    @endunless
</x-app-layout>
