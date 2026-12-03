@php
    $prev = $month->copy()->subMonthNoOverflow()->format('Y-m');
    $next = $month->copy()->addMonthNoOverflow()->format('Y-m');
    $remaining = $summary['total_budget'] - $summary['total_spent'];
@endphp
<x-app-layout title="Anggaran">
    {{-- Navigasi bulan --}}
    <div class="flex items-center justify-between gap-md">
        <a href="{{ route('budgets.index', ['month' => $prev]) }}" class="btn-icon border border-border" aria-label="Bulan sebelumnya"><x-icon name="chevron_left" /></a>
        <h2 class="text-title-lg text-on-surface">{{ $month->translatedFormat('F Y') }}</h2>
        <a href="{{ route('budgets.index', ['month' => $next]) }}" class="btn-icon border border-border" aria-label="Bulan berikutnya"><x-icon name="chevron_right" /></a>
    </div>

    {{-- Ringkasan total --}}
    <article class="card flex flex-col gap-md">
        <div class="flex items-center justify-between">
            <span class="text-label-md text-muted">Total anggaran bulanan</span>
            <span class="text-label-md amount {{ $summary['percent'] >= 100 ? 'text-expense' : 'text-primary' }}">{{ $summary['percent'] }}% terpakai</span>
        </div>
        <div class="flex items-baseline justify-between gap-md flex-wrap">
            <span class="text-metric-lg amount {{ $remaining < 0 ? 'text-expense' : 'text-on-surface' }}">
                {{ rupiah($remaining) }} <span class="text-body-md text-muted font-normal">{{ $remaining < 0 ? 'melebihi' : 'tersisa' }}</span>
            </span>
            <span class="text-body-md text-muted amount">dari {{ rupiah($summary['total_budget']) }}</span>
        </div>
        <div class="h-3 rounded-full bg-surface-subtle overflow-hidden border border-border" role="progressbar"
             aria-valuenow="{{ min($summary['percent'], 100) }}" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full rounded-full {{ $summary['percent'] >= 100 ? 'bg-expense' : 'bg-primary' }}" style="width: {{ min($summary['percent'], 100) }}%"></div>
        </div>
    </article>

    {{-- Per kategori --}}
    @if ($summary['items']->isEmpty())
        <section class="card p-3xl flex flex-col items-center text-center gap-md">
            <x-icon name="savings" class="text-[32px] text-muted" />
            <p class="text-body-md text-muted max-w-sm">Belum ada anggaran untuk bulan ini. Tambahkan di bawah, atau salin dari bulan lalu.</p>
            <form method="POST" action="{{ route('budgets.copy') }}">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                <button class="btn-secondary"><x-icon name="content_copy" class="text-[18px]" />Salin dari bulan lalu</button>
            </form>
        </section>
    @else
        <section class="grid grid-cols-1 md:grid-cols-2 gap-lg">
            @foreach ($summary['items'] as $item)
                @php($b = $item['budget'])
                @php($warn = $item['status'] !== 'safe')
                <article class="card flex flex-col gap-md {{ $warn ? '!border-expense' : '' }}">
                    <div class="flex items-center justify-between gap-sm">
                        <div class="flex items-center gap-sm min-w-0">
                            <span class="w-9 h-9 rounded-md inline-flex items-center justify-center shrink-0 {{ $warn ? 'bg-expense-soft text-on-expense-soft' : 'bg-primary-soft text-on-primary-soft' }}">
                                <x-icon :name="$b->category->icon ?? 'label'" class="text-[18px]" />
                            </span>
                            <h3 class="text-title-md text-on-surface truncate">{{ $b->category->name }}</h3>
                        </div>
                        @if ($item['status'] === 'over')
                            <span class="badge bg-expense-soft text-on-expense-soft">{{ $item['percent'] }}% · Lewat batas</span>
                        @elseif ($item['status'] === 'warning')
                            <span class="badge bg-expense-soft text-on-expense-soft">{{ $item['percent'] }}% · Hampir habis</span>
                        @else
                            <span class="text-label-sm text-on-income-soft">{{ $item['percent'] }}% aman</span>
                        @endif
                    </div>
                    <div class="flex items-baseline justify-between gap-sm">
                        <span class="text-title-md amount {{ $warn ? 'text-expense' : 'text-on-surface' }}">
                            {{ $item['remaining'] < 0 ? 'Lebih '.rupiah(abs($item['remaining'])) : 'Sisa '.rupiah($item['remaining']) }}
                        </span>
                        <span class="text-label-sm text-muted amount">{{ rupiah($item['spent']) }} / {{ rupiah($b->amount) }}</span>
                    </div>
                    <div class="h-2.5 rounded-full overflow-hidden {{ $warn ? 'bg-expense-soft' : 'bg-surface-subtle' }}" role="progressbar"
                         aria-label="Progres {{ $b->category->name }}" aria-valuenow="{{ min($item['percent'], 100) }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full {{ $warn ? 'bg-expense' : 'bg-income' }}" style="width: {{ min($item['percent'], 100) }}%"></div>
                    </div>
                    <form method="POST" action="{{ route('budgets.destroy', $b) }}" class="self-end"
                          x-data @submit.prevent="if (confirm('Hapus anggaran {{ e($b->category->name) }}?')) $el.submit()">
                        @csrf @method('DELETE')
                        <button class="text-label-sm text-muted hover:text-expense min-h-[32px]">Hapus anggaran</button>
                    </form>
                </article>
            @endforeach
        </section>
    @endif

    {{-- Tambah / ubah anggaran --}}
    <section class="card flex flex-col gap-md">
        <h2 class="text-title-lg text-on-surface">Atur anggaran {{ $month->translatedFormat('F') }}</h2>
        <p class="text-body-md text-muted">Pilih kategori pengeluaran. Jika sudah ada, nominalnya akan diperbarui.</p>
        <form method="POST" action="{{ route('budgets.store') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-md items-start">
            @csrf
            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
            <div class="flex flex-col gap-xs">
                <label for="category_id" class="field-label">Kategori</label>
                <select id="category_id" name="category_id" class="field" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category_id')" />
            </div>
            <div class="flex flex-col gap-xs" x-data="{ v: '{{ old('amount') }}' }">
                <label for="budget_amount" class="field-label">Batas (Rp)</label>
                <input id="budget_amount" name="amount" inputmode="numeric" required x-model="v"
                       @input="v = v.replace(/\D/g, '') ? Number(v.replace(/\D/g, '').slice(0, 12)).toLocaleString('id-ID') : ''"
                       placeholder="500.000" class="field amount">
                <x-input-error :messages="$errors->get('amount')" />
                <x-input-error :messages="$errors->get('month')" />
            </div>
            <button type="submit" class="btn-primary sm:mt-[26px]">Simpan</button>
        </form>
    </section>
</x-app-layout>
