@php($moneyInput = "v = v.replace(/\\D/g, '') ? Number(v.replace(/\\D/g, '').slice(0, 12)).toLocaleString('id-ID') : ''")
<x-app-layout title="Transaksi rutin">
    <p class="text-body-md text-muted">Transaksi yang terjadi rutin, seperti bayar kos, langganan, atau gaji, dicatat otomatis sesuai jadwal. Kamu tetap bisa mengubah atau menghapus transaksi yang sudah tercatat.</p>

    @if ($items->isEmpty())
        <section class="card p-3xl flex flex-col items-center text-center gap-md">
            <x-icon name="event_repeat" class="text-[32px] text-muted" />
            <p class="text-body-md text-muted max-w-sm">Belum ada transaksi rutin. Tambahkan di bawah.</p>
        </section>
    @else
        <section class="flex flex-col gap-md">
            @foreach ($items as $item)
                <article class="card flex flex-col sm:flex-row sm:items-center justify-between gap-md {{ $item->active ? '' : 'opacity-70' }}">
                    <div class="flex items-center gap-md min-w-0">
                        <span class="w-10 h-10 rounded-md inline-flex items-center justify-center shrink-0 {{ $item->type === 'income' ? 'bg-income-soft text-on-income-soft' : 'bg-expense-soft text-on-expense-soft' }}">
                            <x-icon :name="$item->category->icon ?? 'event_repeat'" class="text-[20px]" />
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-title-md text-on-surface truncate">{{ $item->note }}</h3>
                            <p class="text-label-sm text-muted">
                                {{ $item->scheduleLabel() }} · {{ $item->category->name ?? 'Kategori otomatis' }} · {{ $item->wallet }}
                            </p>
                            <p class="text-label-sm {{ $item->active ? 'text-primary' : 'text-muted' }}">
                                {{ $item->active ? 'Berikutnya: '.$item->next_run_on->translatedFormat('d F Y') : 'Dijeda' }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between sm:justify-end gap-md">
                        <span class="text-title-md amount {{ $item->type === 'income' ? 'text-income' : 'text-expense' }}">{{ rupiah($item->amount, true, $item->type) }}</span>
                        <form method="POST" action="{{ route('recurring.toggle', $item) }}">
                            @csrf @method('PATCH')
                            <button class="btn-secondary min-h-[36px] text-label-md">{{ $item->active ? 'Jeda' : 'Aktifkan' }}</button>
                        </form>
                        <form method="POST" action="{{ route('recurring.destroy', $item) }}" x-data @submit.prevent="if (confirm('Hapus transaksi rutin ini?')) $el.submit()">
                            @csrf @method('DELETE')
                            <button class="btn-icon" aria-label="Hapus"><x-icon name="delete" class="text-[20px]" /></button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    <section class="card flex flex-col gap-md" x-data="{ type: '{{ old('type', 'expense') }}', frequency: '{{ old('frequency', 'monthly') }}', v: '{{ old('amount') }}' }">
        <h2 class="text-title-lg text-on-surface">Tambah transaksi rutin</h2>
        <form method="POST" action="{{ route('recurring.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            @csrf
            <div class="sm:col-span-2 grid grid-cols-2 gap-sm" role="radiogroup" aria-label="Tipe">
                <label class="chip justify-center cursor-pointer" :class="type === 'expense' && 'chip-active'">
                    <input type="radio" name="type" value="expense" x-model="type" class="sr-only">Pengeluaran
                </label>
                <label class="chip justify-center cursor-pointer" :class="type === 'income' && 'chip-active'">
                    <input type="radio" name="type" value="income" x-model="type" class="sr-only">Pemasukan
                </label>
            </div>
            <div class="flex flex-col gap-xs">
                <label for="rec_note" class="field-label">Nama</label>
                <input id="rec_note" name="note" maxlength="255" required value="{{ old('note') }}" placeholder="Bayar kos" class="field">
                <x-input-error :messages="$errors->get('note')" />
            </div>
            <div class="flex flex-col gap-xs">
                <label for="rec_amount" class="field-label">Nominal (Rp)</label>
                <input id="rec_amount" name="amount" inputmode="numeric" required x-model="v" @input="{{ $moneyInput }}" placeholder="850.000" class="field amount">
                <x-input-error :messages="$errors->get('amount')" />
            </div>
            <div class="flex flex-col gap-xs">
                <label for="rec_category" class="field-label">Kategori</label>
                <select id="rec_category" name="category_id" class="field">
                    <option value="">Otomatis dari nama</option>
                    @foreach (['expense' => 'Pengeluaran', 'income' => 'Pemasukan'] as $t => $label)
                        <optgroup label="{{ $label }}" x-show="type === '{{ $t }}'" :disabled="type !== '{{ $t }}'">
                            @foreach ($categories->get($t, collect()) as $c)
                                <option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category_id')" />
            </div>
            <div class="flex flex-col gap-xs">
                <label for="rec_wallet" class="field-label">Dompet</label>
                <input id="rec_wallet" name="wallet" list="rec-wallets" maxlength="50" required value="{{ old('wallet', 'Tunai') }}" class="field">
                <datalist id="rec-wallets">@foreach ($wallets as $w)<option value="{{ $w }}">@endforeach</datalist>
                <x-input-error :messages="$errors->get('wallet')" />
            </div>
            <div class="flex flex-col gap-xs">
                <label for="rec_frequency" class="field-label">Ulangi</label>
                <select id="rec_frequency" name="frequency" x-model="frequency" class="field">
                    @foreach (\App\Models\RecurringTransaction::FREQUENCIES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="flex flex-col gap-xs" x-show="frequency === 'monthly'">
                <label for="rec_month_day" class="field-label">Setiap tanggal</label>
                <select id="rec_month_day" name="month_day" class="field">
                    @for ($d = 1; $d <= 31; $d++)<option value="{{ $d }}" @selected(old('month_day', now()->day) == $d)>{{ $d }}</option>@endfor
                </select>
                <span class="text-label-sm text-muted">Tanggal 29–31 jatuh di hari terakhir pada bulan yang lebih pendek.</span>
            </div>
            <div class="flex flex-col gap-xs" x-show="frequency === 'weekly'" x-cloak>
                <label for="rec_weekday" class="field-label">Setiap hari</label>
                <select id="rec_weekday" name="weekday" class="field">
                    @foreach (\App\Models\RecurringTransaction::WEEKDAYS as $n => $label)<option value="{{ $n }}" @selected(old('weekday', now()->dayOfWeekIso) == $n)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <x-input-error :messages="$errors->get('day')" />
            <div class="flex flex-col gap-xs">
                <label for="rec_start" class="field-label">Mulai</label>
                <input id="rec_start" name="start_date" type="date" required value="{{ old('start_date', now()->toDateString()) }}" class="field">
                <x-input-error :messages="$errors->get('start_date')" />
            </div>
            <button type="submit" class="btn-primary sm:col-span-2"><x-icon name="event_repeat" class="text-[20px]" />Simpan transaksi rutin</button>
        </form>
    </section>
</x-app-layout>
