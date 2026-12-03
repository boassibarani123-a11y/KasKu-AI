@php
    $options = collect($csv->header)->map(fn ($h, $i) => ['value' => $i, 'label' => 'Kolom '.chr(65 + min($i, 25)).' · '.$h]);
    $split = $mapping['debit'] !== null && $mapping['credit'] !== null;
    $initial = collect($rows)->filter(fn ($r) => $r->valid() && ! $r->duplicate)->pluck('index')->values();
@endphp
<x-app-layout title="Pratinjau impor">
    <div class="max-w-4xl w-full mx-auto flex flex-col gap-lg">
        <section class="card flex items-center justify-between gap-md">
            <div class="flex items-center gap-md min-w-0">
                <span class="w-12 h-12 rounded-md bg-primary-soft text-on-primary-soft inline-flex items-center justify-center shrink-0"><x-icon name="upload_file" class="text-[24px]" /></span>
                <div class="min-w-0">
                    <p class="text-title-md text-on-surface truncate">{{ $meta['name'] }}</p>
                    <p class="text-label-sm text-muted">{{ count($rows) }} baris terbaca{{ $csv->truncated ? ' (dibatasi '.\App\Services\Import\CsvReader::MAX_ROWS.' baris pertama)' : '' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('imports.destroy', $token) }}">
                @csrf @method('DELETE')
                <button type="submit" class="btn-secondary text-label-md">Ganti file</button>
            </form>
        </section>

        {{-- Pemetaan kolom (GET: memperbarui pratinjau) --}}
        <form method="GET" action="{{ route('imports.show', $token) }}" class="card flex flex-col gap-md" x-data="{ split: @js($split) }">
            <div class="flex items-center justify-between gap-md">
                <h2 class="text-title-lg text-on-surface">Pemetaan kolom</h2>
                <label class="inline-flex items-center gap-xs text-label-md text-on-surface">
                    <input type="checkbox" x-model="split" class="rounded border-border text-primary"> Debet & kredit terpisah
                </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-md">
                @foreach (['date' => 'Tanggal', 'description' => 'Keterangan'] as $key => $label)
                    <label class="flex flex-col gap-xs">
                        <span class="field-label">{{ $label }}</span>
                        <select name="{{ $key }}" class="field px-md">
                            @foreach ($options as $o)<option value="{{ $o['value'] }}" @selected($mapping[$key] === $o['value'])>{{ $o['label'] }}</option>@endforeach
                        </select>
                    </label>
                @endforeach
                <label class="flex flex-col gap-xs" x-show="!split">
                    <span class="field-label">Nominal</span>
                    <select name="amount" class="field px-md" :disabled="split">
                        @foreach ($options as $o)<option value="{{ $o['value'] }}" @selected($mapping['amount'] === $o['value'])>{{ $o['label'] }}</option>@endforeach
                    </select>
                </label>
                @foreach (['debit' => 'Debet (keluar)', 'credit' => 'Kredit (masuk)'] as $key => $label)
                    <label class="flex flex-col gap-xs" x-show="split" x-cloak>
                        <span class="field-label">{{ $label }}</span>
                        <select name="{{ $key }}" class="field px-md" :disabled="!split">
                            @foreach ($options as $o)<option value="{{ $o['value'] }}" @selected($mapping[$key] === $o['value'])>{{ $o['label'] }}</option>@endforeach
                        </select>
                    </label>
                @endforeach
                <label class="flex flex-col gap-xs" x-show="!split">
                    <span class="field-label">Penanda DB/CR (opsional)</span>
                    <select name="type" class="field px-md" :disabled="split">
                        <option value="">Tidak ada</option>
                        @foreach ($options as $o)<option value="{{ $o['value'] }}" @selected($mapping['type'] === $o['value'])>{{ $o['label'] }}</option>@endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-xs" x-show="!split">
                    <span class="field-label">Nominal tanpa tanda berarti</span>
                    <select name="positive_as" class="field px-md">
                        <option value="income" @selected($mapping['positive_as'] === 'income')>Pemasukan</option>
                        <option value="expense" @selected($mapping['positive_as'] === 'expense')>Pengeluaran</option>
                    </select>
                </label>
            </div>
            @foreach (['date', 'description', 'amount', 'debit', 'credit'] as $key)<x-input-error :messages="$errors->get($key)" />@endforeach
            <button type="submit" class="btn-secondary self-start">Perbarui pratinjau</button>
        </form>

        {{-- Konfirmasi --}}
        <form method="POST" action="{{ route('imports.confirm', $token) }}" class="flex flex-col gap-lg" x-data="{ selected: @js($initial) }">
            @csrf
            @foreach (['date', 'description', 'amount', 'debit', 'credit', 'type', 'positive_as'] as $key)
                @if ($mapping[$key] !== null)<input type="hidden" name="{{ $key }}" value="{{ $mapping[$key] }}">@endif
            @endforeach

            @if ($stats['duplicate'] > 0)
                <div class="rounded-lg border border-ai-border bg-ai-surface p-lg flex items-start gap-sm">
                    <x-icon name="warning" class="text-[22px] text-ai-accent shrink-0" />
                    <div>
                        <h2 class="text-title-md text-on-ai-surface">{{ $stats['duplicate'] }} transaksi terdeteksi duplikat</h2>
                        <p class="text-body-md text-on-ai-surface">Sudah tercatat sebelumnya, jadi tidak dipilih. Centang manual jika memang transaksi berbeda.</p>
                    </div>
                </div>
            @endif

            <section class="card p-0 overflow-hidden">
                <div class="px-lg py-md border-b border-border flex flex-wrap items-center justify-between gap-sm text-label-md">
                    <span class="text-on-surface">{{ $stats['new'] }} baru · {{ $stats['duplicate'] }} duplikat · {{ $stats['invalid'] }} tidak terbaca</span>
                    <span class="flex gap-md">
                        <button type="button" class="text-primary" @click="selected = @js($initial)">Pilih yang baru</button>
                        <button type="button" class="text-muted" @click="selected = []">Kosongkan</button>
                    </span>
                </div>
                <ul class="divide-y divide-border max-h-[480px] overflow-y-auto">
                    @foreach ($rows as $row)
                        <li class="px-lg py-md flex items-center gap-md {{ $row->valid() ? '' : 'opacity-60' }}">
                            <input type="checkbox" name="selected[]" value="{{ $row->index }}" x-model.number="selected" @disabled(! $row->valid())
                                   class="rounded border-border text-primary w-5 h-5 shrink-0" aria-label="Pilih baris {{ $row->index + 1 }}">
                            <div class="min-w-0 flex-1">
                                <p class="text-title-md text-on-surface truncate">{{ $row->description ?: '(tanpa keterangan)' }}</p>
                                <p class="text-label-sm text-muted flex flex-wrap gap-x-sm">
                                    <span>{{ $row->date ? \Illuminate\Support\Carbon::parse($row->date)->translatedFormat('j M Y') : 'Baris '.($row->index + 1) }}</span>
                                    @if ($row->duplicate)<span class="text-on-ai-surface font-semibold">Duplikat</span>@endif
                                    @if ($row->repeatedInFile)<span class="text-on-ai-surface">Muncul lebih dari sekali di file</span>@endif
                                    @if ($row->error)<span class="text-expense">{{ $row->error }}</span>@endif
                                </p>
                            </div>
                            @if ($row->valid())
                                <span class="text-title-md amount shrink-0 {{ $row->type === 'income' ? 'text-on-income-soft' : 'text-expense' }}">{{ rupiah($row->amount, true, $row->type) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            <div class="card flex flex-col sm:flex-row sm:items-end gap-md">
                <label class="flex flex-col gap-xs flex-1">
                    <span class="field-label">Dompet untuk semua transaksi ini</span>
                    <input name="wallet" list="wallet-options" maxlength="50" required value="{{ old('wallet', 'Rekening bank') }}" class="field">
                    <datalist id="wallet-options">@foreach (\App\Models\Wallet::suggestions() as $w)<option value="{{ $w }}">@endforeach</datalist>
                </label>
                <button type="submit" class="btn-primary sm:min-w-[240px]" :disabled="!selected.length">
                    <span x-text="'Impor ' + selected.length + ' transaksi'"></span>
                </button>
            </div>
            <x-input-error :messages="$errors->get('selected')" />
            <x-input-error :messages="$errors->get('wallet')" />
            <p class="text-label-sm text-muted">Kategori diisi otomatis dari aturan dan koreksimu (tanpa memakai kuota AI). Kamu bisa mengubahnya setelah impor.</p>
        </form>
    </div>
</x-app-layout>
