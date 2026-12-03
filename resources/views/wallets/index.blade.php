@php($moneyInput = "v = v.replace(/\\D/g, '') ? Number(v.replace(/\\D/g, '').slice(0, 12)).toLocaleString('id-ID') : ''")
<x-app-layout title="Dompet & saldo">
    {{-- Total saldo --}}
    <article class="card flex flex-col gap-sm">
        <span class="text-label-md text-muted">Total saldo semua dompet</span>
        <span class="text-metric-lg amount {{ $total < 0 ? 'text-expense' : 'text-on-surface' }}">{{ rupiah($total) }}</span>
        <p class="text-label-sm text-muted">Saldo = saldo awal + pemasukan − pengeluaran + transfer masuk − transfer keluar.</p>
    </article>

    {{-- Daftar dompet --}}
    @if ($items->isEmpty())
        <section class="card p-3xl flex flex-col items-center text-center gap-md">
            <x-icon name="account_balance_wallet" class="text-[32px] text-muted" />
            <p class="text-body-md text-muted max-w-sm">Belum ada dompet. Tambahkan dompet beserta saldo awalnya di bawah.</p>
        </section>
    @else
        <section class="grid grid-cols-1 md:grid-cols-2 gap-lg">
            @foreach ($items as $item)
                <article class="card flex flex-col gap-md" x-data="{ edit: false }">
                    <div class="flex items-center justify-between gap-sm">
                        <div class="flex items-center gap-sm min-w-0">
                            <span class="w-10 h-10 rounded-md inline-flex items-center justify-center shrink-0 bg-primary-soft text-on-primary-soft">
                                <x-icon :name="$item['wallet']->icon ?? 'help'" class="text-[20px]" />
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-title-md text-on-surface truncate">{{ $item['name'] }}</h3>
                                <p class="text-label-sm text-muted">{{ $item['count'] }} transaksi</p>
                            </div>
                        </div>
                        <span class="text-title-lg amount shrink-0 {{ $item['balance'] < 0 ? 'text-expense' : 'text-on-surface' }}">{{ rupiah($item['balance']) }}</span>
                    </div>

                    @if ($item['registered'])
                        <div class="flex items-center justify-between gap-sm text-label-sm text-muted amount">
                            <span>Saldo awal {{ rupiah($item['opening']) }}</span>
                            @if ($item['transfer'] !== 0)<span>Transfer {{ rupiah($item['transfer'], true) }}</span>@endif
                        </div>
                        <div class="flex items-center gap-sm self-end">
                            <button type="button" class="text-label-sm text-primary min-h-[32px]" @click="edit = !edit" x-text="edit ? 'Batal' : 'Ubah'"></button>
                            <form method="POST" action="{{ route('wallets.destroy', $item['wallet']) }}"
                                  x-data @submit.prevent="if (confirm('Hapus dompet {{ e($item['name']) }}?')) $el.submit()">
                                @csrf @method('DELETE')
                                <button class="text-label-sm text-muted hover:text-expense min-h-[32px]">Hapus</button>
                            </form>
                        </div>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('wallets.update', $item['wallet']) }}" class="flex flex-col gap-sm border-t border-border pt-md">
                            @csrf @method('PATCH')
                            <input name="name" value="{{ $item['name'] }}" maxlength="50" required class="field" aria-label="Nama dompet">
                            <select name="icon" class="field" aria-label="Ikon">
                                @foreach (\App\Models\Wallet::ICONS as $icon => $label)
                                    <option value="{{ $icon }}" @selected($item['wallet']->icon === $icon)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div x-data="{ v: '{{ number_format($item['opening'], 0, ',', '.') }}' }">
                                <label class="field-label">Saldo awal (Rp)</label>
                                <input name="opening_balance" x-model="v" inputmode="numeric" class="field amount mt-xs">
                            </div>
                            <button class="btn-primary">Simpan perubahan</button>
                        </form>
                    @else
                        <div class="flex items-center justify-between gap-sm bg-ai-surface border border-ai-border rounded-md px-md py-sm">
                            <span class="text-label-sm text-on-ai-surface">Belum didaftarkan, saldo awal dianggap Rp 0.</span>
                            <a href="{{ route('wallets.index', ['name' => $item['name']]) }}#tambah-dompet" class="text-label-sm text-primary font-semibold shrink-0">Daftarkan</a>
                        </div>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    {{-- Transfer antar-dompet --}}
    <section class="card flex flex-col gap-md">
        <div>
            <h2 class="text-title-lg text-on-surface">Transfer antar-dompet</h2>
            <p class="text-body-md text-muted">Misalnya tarik tunai dari rekening atau isi saldo e-wallet. Transfer tidak dihitung sebagai pemasukan atau pengeluaran.</p>
        </div>
        @if ($wallets->count() < 2)
            <p class="text-body-md text-muted">Daftarkan minimal dua dompet untuk mencatat transfer.</p>
        @else
            <form method="POST" action="{{ route('wallets.transfer') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-md">
                @csrf
                <div class="flex flex-col gap-xs">
                    <label for="from_wallet_id" class="field-label">Dari</label>
                    <select id="from_wallet_id" name="from_wallet_id" class="field" required>
                        @foreach ($wallets as $w)<option value="{{ $w->id }}" @selected(old('from_wallet_id') == $w->id)>{{ $w->name }}</option>@endforeach
                    </select>
                    <x-input-error :messages="$errors->get('from_wallet_id')" />
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="to_wallet_id" class="field-label">Ke</label>
                    <select id="to_wallet_id" name="to_wallet_id" class="field" required>
                        @foreach ($wallets as $w)<option value="{{ $w->id }}" @selected(old('to_wallet_id', $wallets[1]->id ?? null) == $w->id)>{{ $w->name }}</option>@endforeach
                    </select>
                    <x-input-error :messages="$errors->get('to_wallet_id')" />
                </div>
                <div class="flex flex-col gap-xs" x-data="{ v: '{{ old('amount') }}' }">
                    <label for="transfer_amount" class="field-label">Nominal (Rp)</label>
                    <input id="transfer_amount" name="amount" inputmode="numeric" required x-model="v" @input="{{ $moneyInput }}" placeholder="100.000" class="field amount">
                    <x-input-error :messages="$errors->get('amount')" />
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="transfer_date" class="field-label">Tanggal</label>
                    <input id="transfer_date" name="transfer_date" type="date" required value="{{ old('transfer_date', now()->toDateString()) }}" class="field">
                    <x-input-error :messages="$errors->get('transfer_date')" />
                </div>
                <div class="flex flex-col gap-xs sm:col-span-2">
                    <label for="transfer_note" class="field-label">Catatan (opsional)</label>
                    <input id="transfer_note" name="note" maxlength="255" value="{{ old('note') }}" placeholder="Tarik tunai ATM" class="field">
                </div>
                <button type="submit" class="btn-primary sm:col-span-2"><x-icon name="swap_horiz" class="text-[20px]" />Catat transfer</button>
            </form>
        @endif

        @if ($transfers->isNotEmpty())
            <div class="flex flex-col divide-y divide-border border-t border-border">
                @foreach ($transfers as $t)
                    <div class="flex items-center justify-between gap-md py-sm">
                        <div class="min-w-0">
                            <p class="text-title-md text-on-surface truncate">{{ $t->from->name }} → {{ $t->to->name }}</p>
                            <p class="text-label-sm text-muted truncate">{{ $t->transfer_date->translatedFormat('d M Y') }}@if ($t->note) · {{ $t->note }}@endif</p>
                        </div>
                        <div class="flex items-center gap-sm shrink-0">
                            <span class="text-title-md amount text-on-surface">{{ rupiah($t->amount) }}</span>
                            <form method="POST" action="{{ route('wallets.transfers.destroy', $t) }}" x-data @submit.prevent="if (confirm('Hapus transfer ini?')) $el.submit()">
                                @csrf @method('DELETE')
                                <button class="btn-icon w-9 h-9" aria-label="Hapus transfer"><x-icon name="delete" class="text-[18px]" /></button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Tambah dompet --}}
    <section id="tambah-dompet" class="card flex flex-col gap-md">
        <h2 class="text-title-lg text-on-surface">Tambah dompet</h2>
        <form method="POST" action="{{ route('wallets.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-md items-start">
            @csrf
            <div class="flex flex-col gap-xs">
                <label for="wallet_name" class="field-label">Nama</label>
                <input id="wallet_name" name="name" maxlength="50" required value="{{ old('name', $prefill) }}" list="wallet-defaults" placeholder="GoPay" class="field">
                <datalist id="wallet-defaults">@foreach (config('kasku.wallets') as $w)<option value="{{ $w }}">@endforeach</datalist>
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div class="flex flex-col gap-xs">
                <label for="wallet_icon" class="field-label">Jenis</label>
                <select id="wallet_icon" name="icon" class="field">
                    @foreach (\App\Models\Wallet::ICONS as $icon => $label)<option value="{{ $icon }}" @selected(old('icon') === $icon)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="flex flex-col gap-xs" x-data="{ v: '{{ old('opening_balance') }}' }">
                <label for="opening_balance" class="field-label">Saldo awal (Rp)</label>
                <input id="opening_balance" name="opening_balance" x-model="v" inputmode="numeric" placeholder="0" class="field amount">
                <span class="text-label-sm text-muted">Isi saldo saat ini. Awali dengan "-" untuk utang kartu kredit.</span>
                <x-input-error :messages="$errors->get('opening_balance')" />
            </div>
            <button type="submit" class="btn-primary sm:col-span-3"><x-icon name="add" class="text-[20px]" />Tambah dompet</button>
        </form>
    </section>
</x-app-layout>
