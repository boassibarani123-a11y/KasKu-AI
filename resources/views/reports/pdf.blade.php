<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $r['month']->translatedFormat('F Y') }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0; color: #0f766e; }
        h2 { font-size: 12px; margin: 18px 0 6px; padding-bottom: 4px; border-bottom: 1px solid #e2e8f0; }
        .muted { color: #64748b; }
        .right { text-align: right; }
        .income { color: #15803d; }
        .expense { color: #b91c1c; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 9px; color: #64748b; font-weight: normal; border-bottom: 1px solid #e2e8f0; padding: 4px; }
        td { padding: 4px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        .cards td { border: 1px solid #e2e8f0; padding: 8px; width: 25%; }
        .big { font-size: 13px; font-weight: bold; }
        .bar { height: 7px; background: #e2e8f0; }
        .bar div { height: 7px; }
        .footer { position: fixed; bottom: -14px; left: 0; right: 0; font-size: 8px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="footer">Dibuat oleh KasKu AI pada {{ now()->translatedFormat('d F Y H:i') }} WIB. Angka berasal dari catatan pengguna sendiri.</div>

    <table>
        <tr>
            <td style="border:0; padding:0">
                <h1>Laporan Keuangan</h1>
                <div class="muted">{{ $r['month']->translatedFormat('F Y') }}@if ($workspace) · {{ $workspace }}@endif</div>
            </td>
            <td style="border:0; padding:0" class="right muted">KasKu AI</td>
        </tr>
    </table>

    <h2>Ringkasan</h2>
    <table class="cards">
        <tr>
            <td><div class="muted">Pemasukan</div><div class="big income">{{ rupiah($r['income']) }}</div></td>
            <td><div class="muted">Pengeluaran</div><div class="big expense">{{ rupiah($r['expense']) }}</div></td>
            <td><div class="muted">Selisih</div><div class="big {{ $r['net'] >= 0 ? 'income' : 'expense' }}">{{ rupiah($r['net']) }}</div></td>
            <td>
                <div class="muted">Rasio tabungan</div>
                <div class="big">{{ $r['saving_rate'] !== null ? $r['saving_rate'].'%' : '–' }}</div>
            </td>
        </tr>
    </table>
    <p class="muted">
        {{ $r['count'] }} transaksi.
        @if ($r['expense_change'] !== null)
            Pengeluaran {{ $r['expense_change'] >= 0 ? 'naik' : 'turun' }} {{ abs($r['expense_change']) }}% dibanding bulan lalu.
        @endif
    </p>

    <h2>Arus kas 4 bulan</h2>
    <table>
        <tr><th>Bulan</th><th class="right">Pemasukan</th><th class="right">Pengeluaran</th><th class="right">Selisih</th></tr>
        @foreach ($r['cashflow'] as $c)
            <tr>
                <td>{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $c['month'])->translatedFormat('F Y') }}</td>
                <td class="right income">{{ rupiah($c['income']) }}</td>
                <td class="right expense">{{ rupiah($c['expense']) }}</td>
                <td class="right">{{ rupiah($c['income'] - $c['expense']) }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Pengeluaran per kategori</h2>
    @if ($r['expense_categories']->isEmpty())
        <p class="muted">Belum ada pengeluaran bulan ini.</p>
    @else
        <table>
            <tr><th style="width:32%">Kategori</th><th style="width:34%"></th><th class="right">Transaksi</th><th class="right">Total</th><th class="right">Porsi</th></tr>
            @foreach ($r['expense_categories'] as $c)
                <tr>
                    <td>{{ $c['name'] }}</td>
                    <td><div class="bar"><div style="width: {{ min(100, $c['percent']) }}%; background: {{ preg_match('/^#[0-9A-Fa-f]{6}$/', $c['color']) ? $c['color'] : '#64748B' }}"></div></div></td>
                    <td class="right">{{ $c['count'] }}</td>
                    <td class="right">{{ rupiah($c['total']) }}</td>
                    <td class="right">{{ $c['percent'] }}%</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($r['income_categories']->isNotEmpty())
        <h2>Pemasukan per kategori</h2>
        <table>
            <tr><th>Kategori</th><th class="right">Transaksi</th><th class="right">Total</th></tr>
            @foreach ($r['income_categories'] as $c)
                <tr><td>{{ $c['name'] }}</td><td class="right">{{ $c['count'] }}</td><td class="right income">{{ rupiah($c['total']) }}</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Daftar transaksi</h2>
    @if ($transactions->isEmpty())
        <p class="muted">Tidak ada transaksi.</p>
    @else
        <table>
            <tr><th style="width:13%">Tanggal</th><th style="width:20%">Kategori</th><th style="width:14%">Dompet</th><th>Catatan</th><th class="right" style="width:17%">Nominal</th></tr>
            @foreach ($transactions as $t)
                <tr>
                    <td>{{ $t->transaction_date->format('d/m/Y') }}</td>
                    <td>{{ $t->category?->name ?? 'Tanpa kategori' }}</td>
                    <td>{{ $t->wallet }}</td>
                    <td>{{ \Illuminate\Support\Str::limit((string) $t->note, 60) }}</td>
                    <td class="right {{ $t->type }}">{{ $t->type === 'income' ? '+' : '−' }}{{ rupiah($t->amount) }}</td>
                </tr>
            @endforeach
        </table>
        @if ($transactions->count() >= 1000)
            <p class="muted">Hanya 1.000 transaksi pertama yang ditampilkan. Gunakan export CSV untuk data lengkap.</p>
        @endif
    @endif
</body>
</html>
