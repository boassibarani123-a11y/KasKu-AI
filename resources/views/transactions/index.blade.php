<x-app-layout title="Transaksi">
    <x-slot name="actions">
        <a href="{{ route('transactions.create') }}" class="btn-primary" aria-label="Catat transaksi"><x-icon name="add" class="text-[20px]" /><span class="hidden sm:inline">Catat transaksi</span></a>
    </x-slot>

    {{-- Pencarian & filter (GET, ikut pagination) --}}
    <form method="GET" action="{{ route('transactions.index') }}" class="flex flex-col gap-md" x-data>
        <label class="relative flex items-center">
            <span class="sr-only">Cari transaksi</span>
            <x-icon name="search" class="text-[20px] text-muted absolute left-md pointer-events-none" />
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"
                   placeholder="Cari Warteg, Gojek, kategori, atau catatan..." class="field pl-10">
            <input type="hidden" name="type" value="{{ $filters['type'] ?? '' }}">
        </label>

        <div class="flex items-center gap-sm overflow-x-auto pb-xs">
            @foreach (['' => 'Semua', 'expense' => 'Pengeluaran', 'income' => 'Pemasukan'] as $value => $label)
                <a href="{{ route('transactions.index', array_filter(array_merge($filters, ['type' => $value]))) }}"
                   class="chip {{ ($filters['type'] ?? '') === $value ? 'chip-active' : '' }}"
                   aria-pressed="{{ ($filters['type'] ?? '') === $value ? 'true' : 'false' }}">{{ $label }}</a>
            @endforeach

            <label class="shrink-0">
                <span class="sr-only">Filter kategori</span>
                <select name="category_id" class="field rounded-full min-w-[180px]" @change="$el.form.submit()">
                    <option value="">Semua kategori</option>
                    @foreach ($categories->groupBy('type') as $type => $items)
                        <optgroup label="{{ $type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}">
                            @foreach ($items as $category)
                                <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </label>

            <button type="submit" class="chip"><x-icon name="search" class="text-[18px]" />Cari</button>
            @if (array_filter($filters))
                <a href="{{ route('transactions.index') }}" class="chip text-muted"><x-icon name="close" class="text-[18px]" />Reset</a>
            @endif
        </div>
    </form>

    @if ($transactions->isEmpty())
        <section class="card p-3xl flex flex-col items-center text-center gap-md">
            <span class="w-14 h-14 rounded-full bg-surface-subtle text-muted inline-flex items-center justify-center">
                <x-icon name="receipt_long" class="text-[28px]" />
            </span>
            <div class="flex flex-col gap-xs max-w-sm">
                <h2 class="text-headline-md text-on-surface">{{ array_filter($filters) ? 'Belum ada transaksi yang cocok' : 'Belum ada transaksi' }}</h2>
                <p class="text-body-md text-muted">Coba ubah kata kunci pencarian, hapus filter kategori, atau catat transaksi pertamamu hari ini.</p>
            </div>
            <a href="{{ route('transactions.create') }}" class="btn-primary">Catat transaksi</a>
        </section>
    @else
        <div class="flex flex-col gap-lg">
            @foreach ($groups as $date => $items)
                @php($d = \Illuminate\Support\Carbon::parse($date))
                @php($subtotal = $items->sum(fn ($t) => $t->signedAmount()))
                <section class="flex flex-col gap-sm">
                    <div class="flex items-center justify-between px-xs">
                        <h2 class="text-label-md text-muted">
                            {{ $d->isToday() ? 'Hari ini, ' : ($d->isYesterday() ? 'Kemarin, ' : '') }}{{ $d->translatedFormat('j M Y') }}
                        </h2>
                        <span class="text-label-md amount {{ $subtotal >= 0 ? 'text-on-income-soft' : 'text-on-expense-soft' }}">
                            {{ ($subtotal >= 0 ? '+' : '-').rupiah(abs($subtotal)) }}
                        </span>
                    </div>
                    <div class="card p-0 divide-y divide-border">
                        @foreach ($items as $tx)
                            @include('transactions._row', ['tx' => $tx])
                        @endforeach
                    </div>
                </section>
            @endforeach

            <x-pagination :paginator="$transactions" label="transaksi" />
        </div>
    @endif
</x-app-layout>
