<?php

namespace App\Services\Ai;

/**
 * Insight berbasis aturan (tanpa AI) dari ringkasan agregat. Dipakai saat AI tidak tersedia.
 */
class InsightFallback
{
    public function make(array $ctx): array
    {
        $expense = $ctx['bulan_ini']['pengeluaran'];
        $tips = [];

        if ($ctx['bulan_ini']['jumlah_transaksi'] === 0) {
            return ['insight' => 'Belum ada transaksi bulan ini. Catat pengeluaran pertamamu supaya ringkasan bisa dibuat.', 'tips' => []];
        }

        $top = $ctx['pengeluaran_per_kategori'][0] ?? null;
        $text = 'Pengeluaran bulan ini '.rupiah($expense).'.';

        if ($top) {
            $text .= ' Pos terbesar: '.$top['kategori'].' ('.rupiah($top['bulan_ini']).')';
            $text .= $top['perubahan_persen'] !== null
                ? ', '.($top['perubahan_persen'] >= 0 ? 'naik ' : 'turun ').abs($top['perubahan_persen']).'% dari bulan lalu.'
                : '.';
        }

        if ($ctx['pengeluaran_7_hari_sebelumnya'] > 0) {
            $change = (int) round(($ctx['pengeluaran_7_hari_terakhir'] - $ctx['pengeluaran_7_hari_sebelumnya']) / $ctx['pengeluaran_7_hari_sebelumnya'] * 100);
            if (abs($change) >= 15) {
                $tips[] = 'Pengeluaran 7 hari terakhir '.($change > 0 ? 'naik ' : 'turun ').abs($change).'% dibanding minggu sebelumnya.';
            }
        }

        foreach ($ctx['anggaran'] as $budget) {
            if ($budget['persen'] >= 80) {
                $tips[] = 'Anggaran '.$budget['kategori'].' sudah terpakai '.$budget['persen'].'%.';
            }
        }

        return ['insight' => $text, 'tips' => array_slice($tips, 0, 3)];
    }
}
