<?php

namespace App\Services\Ai;

use App\Models\Transaction;
use App\Services\BudgetSummary;
use Illuminate\Support\Carbon;

/**
 * Menyusun ringkasan AGREGAT workspace aktif untuk model: hanya angka per kategori/periode.
 * Tidak memuat catatan transaksi, nama dompet, nama/email user, atau nomor rekening.
 */
class AiContextBuilder
{
    public function __construct(private BudgetSummary $budgets) {}

    public function build(?Carbon $month = null): array
    {
        $month = ($month ?? now())->copy()->startOfMonth();
        $prev = $month->copy()->subMonthNoOverflow();
        $today = now();

        $current = $this->byCategory($month, $month->copy()->endOfMonth());
        $previous = $this->byCategory($prev, $prev->copy()->endOfMonth());

        $categories = collect($current['expense_by_category'])->map(function ($total, $name) use ($previous) {
            $before = $previous['expense_by_category'][$name] ?? 0;

            return [
                'kategori' => $name,
                'bulan_ini' => $total,
                'bulan_lalu' => $before,
                'perubahan_persen' => $before > 0 ? (int) round(($total - $before) / $before * 100) : null,
            ];
        })->sortByDesc('bulan_ini')->take(8)->values()->all();

        $last7 = $this->expenseBetween($today->copy()->subDays(6)->startOfDay(), $today);
        $prev7 = $this->expenseBetween($today->copy()->subDays(13)->startOfDay(), $today->copy()->subDays(7)->endOfDay());

        $budget = $this->budgets->forMonth($month);

        $context = [
            'mata_uang' => 'IDR',
            'bulan' => $month->translatedFormat('F Y'),
            'hari_ke' => min($today->day, $month->daysInMonth),
            'jumlah_hari_bulan' => $month->daysInMonth,
            'jumlah_hari_bulan_lalu' => $prev->daysInMonth,
            'bulan_ini' => ['pemasukan' => $current['income'], 'pengeluaran' => $current['expense'], 'jumlah_transaksi' => $current['count']],
            'bulan_lalu' => ['pemasukan' => $previous['income'], 'pengeluaran' => $previous['expense']],
            'pengeluaran_7_hari_terakhir' => $last7,
            'pengeluaran_7_hari_sebelumnya' => $prev7,
            'pengeluaran_per_kategori' => $categories,
            'anggaran' => $budget['items']->map(fn ($i) => [
                'kategori' => $i['budget']->category->name,
                'batas' => $i['budget']->amount,
                'terpakai' => $i['spent'],
                'persen' => $i['percent'],
            ])->values()->all(),
        ];

        return $context + ['fakta' => $this->facts($context)];
    }

    /**
     * Fakta siap pakai dalam kalimat (dihitung di PHP, bukan oleh model). Model kecil sering salah membaca
     * angka mentah (mis. menyebut kategori yang turun sebagai "naik"), jadi model cukup merangkai kalimat ini.
     *
     * @return list<string>
     */
    public function facts(array $c): array
    {
        $rp = fn (int $v) => 'Rp '.number_format($v, 0, ',', '.');
        $change = fn (int $now, int $before) => $before > 0 ? (int) round(($now - $before) / $before * 100) : null;
        $day = $c['hari_ke'];
        $days = $c['jumlah_hari_bulan'];
        $now = $c['bulan_ini'];
        $prev = $c['bulan_lalu'];
        $facts = ["Periode: {$c['bulan']}, hari ke-{$day} dari {$days}."];

        if ($now['jumlah_transaksi'] === 0) {
            $facts[] = 'Belum ada transaksi tercatat bulan ini.';
        } else {
            $facts[] = "Bulan ini: pemasukan {$rp($now['pemasukan'])}, pengeluaran {$rp($now['pengeluaran'])}, dari {$now['jumlah_transaksi']} transaksi.";
        }
        $facts[] = "Bulan lalu (sebulan penuh): pemasukan {$rp($prev['pemasukan'])}, pengeluaran {$rp($prev['pengeluaran'])}.";

        // Bandingkan rata-rata harian, karena bulan ini belum selesai.
        $prevDays = $c['jumlah_hari_bulan_lalu'];
        $avgNow = (int) round($now['pengeluaran'] / max($day, 1));
        $avgPrev = (int) round($prev['pengeluaran'] / max($prevDays, 1));
        if ($avgPrev > 0 && $now['pengeluaran'] > 0) {
            $pct = $change($avgNow, $avgPrev);
            $trend = match (true) {
                $pct >= 10 => "LEBIH BOROS {$pct}% dari bulan lalu",
                $pct <= -10 => 'LEBIH HEMAT '.abs($pct).'% dari bulan lalu',
                default => 'kurang lebih sama dengan bulan lalu',
            };
            // Kesimpulan utama ditaruh paling atas supaya model kecil tidak salah tangkap.
            array_unshift($facts, "KESIMPULAN: bulan ini pengguna {$trend} (dihitung dari rata-rata pengeluaran per hari: "
                ."bulan ini {$rp($avgNow)}/hari, bulan lalu {$rp($avgPrev)}/hari).");
        }

        $pct7 = $change($c['pengeluaran_7_hari_terakhir'], $c['pengeluaran_7_hari_sebelumnya']);
        $facts[] = "Pengeluaran 7 hari terakhir {$rp($c['pengeluaran_7_hari_terakhir'])}, 7 hari sebelumnya {$rp($c['pengeluaran_7_hari_sebelumnya'])}"
            .($pct7 === null ? '.' : ($pct7 > 0 ? " (naik {$pct7}%)." : ($pct7 < 0 ? ' (turun '.abs($pct7).'%).' : ' (sama).')));

        $cats = collect($c['pengeluaran_per_kategori']);
        if ($cats->isNotEmpty()) {
            $facts[] = 'Pengeluaran terbesar bulan ini per kategori: '
                .$cats->take(3)->map(fn ($k) => "{$k['kategori']} {$rp($k['bulan_ini'])}")->implode(', ').'.';

            // Naik/turun dihitung dari rata-rata harian juga, supaya adil terhadap bulan yang belum selesai.
            $moves = $cats->map(function ($k) use ($day, $prevDays, $change) {
                $pct = $change((int) round($k['bulan_ini'] / max($day, 1)), (int) round($k['bulan_lalu'] / max($prevDays, 1)));

                return $k + ['pct' => $pct];
            });
            $up = $moves->filter(fn ($k) => $k['pct'] === null || $k['pct'] >= 10)->sortByDesc(fn ($k) => $k['pct'] ?? PHP_INT_MAX);
            $down = $moves->filter(fn ($k) => $k['pct'] !== null && $k['pct'] <= -10);
            $facts[] = $up->isEmpty()
                ? 'Tidak ada kategori yang naik dibanding bulan lalu.'
                : 'Kategori yang NAIK dibanding bulan lalu (rata-rata per hari): '
                    .$up->map(fn ($k) => $k['pct'] === null
                        ? "{$k['kategori']} (baru muncul bulan ini, {$rp($k['bulan_ini'])})"
                        : "{$k['kategori']} ({$rp($k['bulan_ini'])} dalam {$day} hari, padahal bulan lalu {$rp($k['bulan_lalu'])} sebulan penuh; +{$k['pct']}% per hari)")
                        ->implode(', ').'.';
            if ($down->isNotEmpty()) {
                $facts[] = 'Kategori yang TURUN dibanding bulan lalu (rata-rata per hari): '
                    .$down->map(fn ($k) => "{$k['kategori']} ({$k['pct']}%)")->implode(', ').'.';
            }
        }

        if ($c['anggaran'] === []) {
            $facts[] = 'Pengguna BELUM membuat anggaran bulan ini, jadi belum bisa dinilai aman atau tidak. Sarankan membuat anggaran di menu Anggaran.';
        } else {
            foreach ($c['anggaran'] as $b) {
                $status = $b['persen'] >= 100 ? 'TERLEWATI' : ($b['persen'] >= 80 ? 'hampir habis' : 'aman');
                $facts[] = "Anggaran {$b['kategori']}: terpakai {$rp($b['terpakai'])} dari {$rp($b['batas'])} ({$b['persen']}%), status {$status}.";
            }
        }

        return $facts;
    }

    private function byCategory(Carbon $from, Carbon $to): array
    {
        $rows = Transaction::query()
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->whereBetween('transactions.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("transactions.type, COALESCE(categories.name, 'Tanpa kategori') as cat, SUM(transactions.amount) as total, COUNT(*) as n")
            ->groupBy('transactions.type', 'cat')
            ->get();

        return [
            'income' => (int) $rows->where('type', 'income')->sum('total'),
            'expense' => (int) $rows->where('type', 'expense')->sum('total'),
            'count' => (int) $rows->sum('n'),
            'expense_by_category' => $rows->where('type', 'expense')->mapWithKeys(fn ($r) => [$r->cat => (int) $r->total])->all(),
        ];
    }

    private function expenseBetween(Carbon $from, Carbon $to): int
    {
        return (int) Transaction::where('type', 'expense')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
    }
}
