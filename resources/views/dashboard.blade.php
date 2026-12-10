<x-app-layout title="Beranda">
    {{-- Tawaran pasang aplikasi (hilang bila sudah terpasang atau ditutup; muncul lagi setelah 14 hari) --}}
    <section x-data x-show="$store.install.offer" x-cloak
             class="card-flat border border-primary/30 bg-primary-soft p-md flex items-center gap-md mb-lg">
        <img src="/icons/icon-192.png" alt="" width="40" height="40" class="w-10 h-10 rounded-xl shadow-sm shrink-0">
        <p class="flex-1 min-w-0 text-body-md text-on-primary-soft"><strong>Pasang KasKu di HP</strong> supaya bisa dibuka dari layar utama.</p>
        <button type="button" class="btn-primary min-h-[40px] shrink-0" @click="$store.install.install()">Pasang</button>
        <button type="button" class="btn-icon shrink-0" @click="$store.install.dismiss()" aria-label="Tutup tawaran pasang aplikasi">
            <x-icon name="close" class="text-[20px]" />
        </button>
    </section>
    {{-- Saldo + pemasukan/pengeluaran --}}
    <section class="grid grid-cols-1 md:grid-cols-12 gap-lg">
        <article class="md:col-span-6 card flex flex-col justify-between gap-md">
            <div class="flex items-center justify-between">
                <span class="text-label-md text-muted">Total saldo</span>
                <span class="text-label-sm text-muted">{{ $month->translatedFormat('F Y') }}</span>
            </div>
            <div>
                <p class="text-metric-lg amount {{ $data['balance'] < 0 ? 'text-expense' : 'text-on-surface' }}">{{ rupiah($data['balance']) }}</p>
                <p class="text-body-md text-muted mt-xs">{{ $data['wallets']->isEmpty() ? 'Belum ada transaksi' : $data['wallets']->join(', ', ', dan ') }}</p>
            </div>
        </article>
        <div class="md:col-span-6 grid grid-cols-2 gap-lg">
            <article class="card flex flex-col justify-between gap-sm">
                <div class="flex items-center gap-xs text-on-income-soft">
                    <x-icon name="south_west" class="text-[18px]" /><span class="text-label-md">Pemasukan</span>
                </div>
                <p class="text-metric-md text-on-income-soft amount">{{ rupiah($data['month_income']) }}</p>
                <span class="text-label-sm text-muted">Bulan ini</span>
            </article>
            <article class="card flex flex-col justify-between gap-sm">
                <div class="flex items-center gap-xs text-expense">
                    <x-icon name="north_east" class="text-[18px]" /><span class="text-label-md">Pengeluaran</span>
                </div>
                <p class="text-metric-md text-expense amount">{{ rupiah($data['month_expense']) }}</p>
                <span class="text-label-sm text-muted">Bulan ini</span>
            </article>
        </div>
    </section>

    {{-- Kartu insight: AI bila tersedia, selain itu ringkasan otomatis berbasis aturan --}}
    @php($isAi = $insight['source'] === 'ai')
    <article class="bg-ai-surface border border-ai-border rounded-lg p-xl flex flex-col sm:flex-row sm:items-start justify-between gap-md">
        <div class="flex items-start gap-md min-w-0">
            <x-icon name="auto_awesome" fill class="text-[22px] text-ai-accent shrink-0 mt-[2px]" />
            <div class="flex flex-col gap-xs min-w-0">
                <h2 class="text-title-md text-on-ai-surface flex items-center gap-xs">
                    {{ $isAi ? 'Insight AI' : 'Ringkasan otomatis' }}
                    @if ($insight['at'])<span class="text-label-sm font-normal opacity-80">· {{ $insight['at']->diffForHumans() }}</span>@endif
                </h2>
                <p class="text-body-md text-on-ai-surface">{{ $insight['content']['insight'] ?? '' }}</p>
                @if (! empty($insight['content']['tips']))
                    <ul class="list-disc pl-lg text-body-md text-on-ai-surface">
                        @foreach ($insight['content']['tips'] as $tip)<li>{{ $tip }}</li>@endforeach
                    </ul>
                @endif
                @if ($isAi)<p class="text-label-sm text-on-ai-surface opacity-80">Dibuat AI dari ringkasan angka, bukan saran keuangan profesional.</p>@endif
            </div>
        </div>
        <div class="flex sm:flex-col gap-xs shrink-0">
            @if ($aiEnabled)
                <form method="POST" action="{{ route('ai.insight') }}">
                    @csrf
                    <button type="submit" class="btn bg-surface text-on-ai-surface border border-ai-border w-full">{{ $isAi ? 'Perbarui' : 'Buat insight AI' }}</button>
                </form>
            @endif
            <a href="{{ route('assistant') }}" class="btn bg-surface text-on-ai-surface border border-ai-border">Tanya AI</a>
        </div>
    </article>

    @foreach ($budgetAlerts as $alert)
        <a href="{{ route('budgets.index') }}" class="rounded-lg border border-expense/40 bg-expense-soft px-lg py-md flex items-center gap-sm text-label-md text-on-expense-soft">
            <x-icon name="warning" class="text-[20px]" />
            Anggaran {{ $alert['budget']->category->name }} sudah terpakai {{ $alert['percent'] }}%.
        </a>
    @endforeach

    <section class="grid grid-cols-1 lg:grid-cols-12 gap-lg">
        {{-- Donut pengeluaran per kategori --}}
        <article class="lg:col-span-5 card flex flex-col gap-lg">
            <div class="flex items-center justify-between">
                <h2 class="text-title-lg text-on-surface">Pengeluaran per kategori</h2>
                <a href="{{ route('budgets.index') }}" class="text-label-md text-primary hover:underline">Anggaran</a>
            </div>
            @if (empty($data['segments']))
                <p class="text-body-md text-muted">Belum ada pengeluaran bulan ini.</p>
            @else
                <div class="flex items-center gap-xl">
                    <div class="relative w-32 h-32 shrink-0">
                        <svg viewBox="0 0 36 36" class="w-32 h-32 -rotate-90" role="img" aria-label="Grafik pengeluaran per kategori">
                            <circle cx="18" cy="18" r="14" fill="none" stroke="rgb(var(--c-border))" stroke-width="4.5"></circle>
                            @foreach ($data['segments'] as $s)
                                <circle cx="18" cy="18" r="14" fill="none" pathLength="100" stroke="{{ $s['color'] }}" stroke-width="4.5"
                                        stroke-dasharray="{{ $s['percent'] }} 100" stroke-dashoffset="{{ $s['offset'] }}"></circle>
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-label-sm text-muted">Total</span>
                            <span class="text-label-lg text-on-surface amount">{{ rupiah_short($data['month_expense']) }}</span>
                        </div>
                    </div>
                    <ul class="flex-1 flex flex-col gap-sm min-w-0">
                        @foreach ($data['segments'] as $s)
                            <li class="flex items-center justify-between gap-sm text-body-md">
                                <span class="flex items-center gap-xs text-on-surface min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $s['color'] }}"></span>
                                    <span class="truncate">{{ $s['name'] }}</span>
                                </span>
                                <span class="text-label-md amount">{{ round($s['percent']) }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </article>

        {{-- Transaksi terbaru --}}
        <article class="lg:col-span-7 card flex flex-col gap-md">
            <div class="flex items-center justify-between">
                <h2 class="text-title-lg text-on-surface">Transaksi terbaru</h2>
                <a href="{{ route('transactions.index') }}" class="text-label-md text-primary hover:underline">Lihat semua</a>
            </div>
            @if ($data['recent']->isEmpty())
                <div class="flex flex-col items-start gap-md">
                    <p class="text-body-md text-muted">Belum ada transaksi. Yuk catat yang pertama!</p>
                    <a href="{{ route('transactions.create') }}" class="btn-primary">Catat transaksi</a>
                </div>
            @else
                <div class="divide-y divide-border -mx-lg">
                    @foreach ($data['recent'] as $tx)
                        @include('transactions._row', ['tx' => $tx, 'actions' => false, 'showDate' => true])
                    @endforeach
                </div>
            @endif
        </article>
    </section>
</x-app-layout>
