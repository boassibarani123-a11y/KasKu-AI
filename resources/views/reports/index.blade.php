@php($r = $report)
<x-app-layout title="Laporan">
    <x-slot name="actions">
        <a href="{{ route('reports.export', ['month' => $r['month']->format('Y-m')]) }}" class="btn-secondary text-label-md">
            <x-icon name="download" class="text-[18px]" />Export CSV
        </a>
        <a href="{{ route('reports.pdf', ['month' => $r['month']->format('Y-m')]) }}" class="btn-secondary text-label-md">
            <x-icon name="picture_as_pdf" class="text-[18px]" />PDF
        </a>
    </x-slot>

    <div class="max-w-4xl w-full mx-auto flex flex-col gap-lg">
        {{-- Pemilih bulan --}}
        <nav class="card flex items-center justify-between gap-md py-md" aria-label="Pilih bulan">
            <a href="{{ route('reports.index', ['month' => $prev]) }}" class="btn-icon border border-border" aria-label="Bulan sebelumnya"><x-icon name="chevron_left" class="text-[22px]" /></a>
            <span class="text-title-lg text-on-surface">{{ $r['month']->translatedFormat('F Y') }}</span>
            @if ($next)
                <a href="{{ route('reports.index', ['month' => $next]) }}" class="btn-icon border border-border" aria-label="Bulan berikutnya"><x-icon name="chevron_right" class="text-[22px]" /></a>
            @else
                <span class="btn-icon border border-border opacity-40" aria-hidden="true"><x-icon name="chevron_right" class="text-[22px]" /></span>
            @endif
        </nav>

        <section class="grid grid-cols-2 lg:grid-cols-4 gap-lg">
            <article class="card flex flex-col gap-xs">
                <span class="text-label-md text-muted">Pemasukan</span>
                <span class="text-metric-md text-on-income-soft amount">{{ rupiah($r['income']) }}</span>
            </article>
            <article class="card flex flex-col gap-xs">
                <span class="text-label-md text-muted">Pengeluaran</span>
                <span class="text-metric-md text-expense amount">{{ rupiah($r['expense']) }}</span>
                @if ($r['expense_change'] !== null)
                    <span class="text-label-sm {{ $r['expense_change'] > 0 ? 'text-expense' : 'text-on-income-soft' }}">{{ $r['expense_change'] > 0 ? 'Naik' : 'Turun' }} {{ abs($r['expense_change']) }}% vs bulan lalu</span>
                @endif
            </article>
            <article class="card flex flex-col gap-xs">
                <span class="text-label-md text-muted">Selisih bersih</span>
                <span class="text-metric-md amount {{ $r['net'] < 0 ? 'text-expense' : 'text-on-surface' }}">{{ ($r['net'] > 0 ? '+' : ($r['net'] < 0 ? '-' : '')).rupiah(abs($r['net'])) }}</span>
            </article>
            <article class="card flex flex-col gap-xs">
                <span class="text-label-md text-muted">Rasio menabung</span>
                <span class="text-metric-md text-on-surface amount">{{ $r['saving_rate'] !== null ? number_format($r['saving_rate'], 1, ',', '.').'%' : '–' }}</span>
                <span class="text-label-sm text-muted">{{ $r['count'] }} transaksi</span>
            </article>
        </section>

        {{-- Arus kas 4 bulan --}}
        <article class="card flex flex-col gap-lg">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <h2 class="text-title-lg text-on-surface">Arus kas 4 bulan terakhir</h2>
                <div class="flex items-center gap-md text-label-sm text-muted">
                    <span class="inline-flex items-center gap-xs"><span class="w-2.5 h-2.5 rounded-sm bg-income"></span>Pemasukan</span>
                    <span class="inline-flex items-center gap-xs"><span class="w-2.5 h-2.5 rounded-sm bg-expense"></span>Pengeluaran</span>
                </div>
            </div>
            <div class="grid grid-cols-4 gap-lg items-end h-48" role="img" aria-label="Grafik pemasukan dan pengeluaran 4 bulan terakhir">
                @foreach ($r['cashflow'] as $c)
                    <a href="{{ route('reports.index', ['month' => $c['month']]) }}" class="flex flex-col items-center gap-xs h-full justify-end group"
                       title="{{ $c['label'] }}: masuk {{ rupiah($c['income']) }}, keluar {{ rupiah($c['expense']) }}">
                        <div class="flex items-end gap-xs h-full w-full justify-center">
                            <div class="w-1/3 max-w-[28px] rounded-t-sm bg-income transition group-hover:opacity-80" style="height: {{ max($c['income_pct'], $c['income'] ? 2 : 0) }}%"></div>
                            <div class="w-1/3 max-w-[28px] rounded-t-sm bg-expense transition group-hover:opacity-80" style="height: {{ max($c['expense_pct'], $c['expense'] ? 2 : 0) }}%"></div>
                        </div>
                        <span class="text-label-sm {{ $c['month'] === $r['month']->format('Y-m') ? 'text-primary font-semibold' : 'text-muted' }}">{{ $c['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </article>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-lg">
            <article class="lg:col-span-7 card flex flex-col gap-md">
                <h2 class="text-title-lg text-on-surface">Kategori pengeluaran terbesar</h2>
                @forelse ($r['expense_categories'] as $c)
                    <div class="flex flex-col gap-xs">
                        <div class="flex items-center justify-between gap-md">
                            <div class="flex items-center gap-md min-w-0">
                                <span class="w-10 h-10 rounded-md bg-surface-subtle inline-flex items-center justify-center shrink-0"><x-icon :name="$c['icon']" class="text-[20px]" /></span>
                                <div class="min-w-0">
                                    <p class="text-title-md text-on-surface truncate">{{ $c['name'] }}</p>
                                    <p class="text-label-sm text-muted">{{ $c['count'] }} transaksi · {{ number_format($c['percent'], 1, ',', '.') }}%</p>
                                </div>
                            </div>
                            <span class="text-title-md amount text-on-surface shrink-0">{{ rupiah($c['total']) }}</span>
                        </div>
                        <div class="h-1.5 rounded-full bg-surface-subtle overflow-hidden"><div class="h-full rounded-full" style="width: {{ $c['percent'] }}%; background: {{ $c['color'] }}"></div></div>
                    </div>
                @empty
                    <p class="text-body-md text-muted">Belum ada pengeluaran di bulan ini.</p>
                @endforelse
            </article>
            <article class="lg:col-span-5 card flex flex-col gap-md">
                <h2 class="text-title-lg text-on-surface">Sumber pemasukan</h2>
                @forelse ($r['income_categories'] as $c)
                    <div class="flex items-center justify-between gap-md text-body-md">
                        <span class="flex items-center gap-sm min-w-0"><x-icon :name="$c['icon']" class="text-[18px] text-on-income-soft" /><span class="truncate">{{ $c['name'] }}</span></span>
                        <span class="amount text-on-income-soft shrink-0">{{ rupiah($c['total']) }}</span>
                    </div>
                @empty
                    <p class="text-body-md text-muted">Belum ada pemasukan di bulan ini.</p>
                @endforelse
            </article>
        </section>

        <form method="GET" action="{{ route('reports.export') }}" class="card flex flex-col sm:flex-row sm:items-end gap-md">
            <div class="flex flex-col gap-xs flex-1">
                <label for="from" class="field-label">Export rentang tanggal: dari</label>
                <input id="from" type="date" name="from" required value="{{ $r['month']->copy()->startOfMonth()->toDateString() }}" class="field px-md">
            </div>
            <div class="flex flex-col gap-xs flex-1">
                <label for="to" class="field-label">sampai</label>
                <input id="to" type="date" name="to" required value="{{ $r['month']->copy()->endOfMonth()->toDateString() }}" class="field px-md">
            </div>
            <button type="submit" class="btn-primary"><x-icon name="download" class="text-[18px]" />Unduh CSV</button>
        </form>
        <p class="text-label-sm text-muted text-center">Rentang export maksimal 1 tahun. File berisi data workspace ini saja.</p>
    </div>
</x-app-layout>
