<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reports\ReportRequest;
use App\Models\Transaction;
use App\Services\MonthlyReport;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportRequest $request, MonthlyReport $report): View
    {
        $month = $request->month();

        return view('reports.index', [
            'report' => $report->build($month),
            'prev' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'next' => $month->copy()->addMonthNoOverflow()->lte(now()->startOfMonth()) ? $month->copy()->addMonthNoOverflow()->format('Y-m') : null,
        ]);
    }

    /**
     * Export CSV (UTF-8 + BOM agar rapi di Excel). Sel teks yang diawali = + - @ diberi petik
     * agar tidak dieksekusi sebagai formula (CSV injection).
     */
    public function export(ReportRequest $request): StreamedResponse
    {
        [$from, $to] = $request->range();
        $filename = 'kasku-transaksi-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        $query = Transaction::query()
            ->with(['category:id,name', 'user:id,name'])
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('transaction_date')
            ->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Tipe', 'Kategori', 'Dompet', 'Catatan', 'Nominal (Rp)', 'Nominal bertanda (Rp)', 'Sumber', 'Dicatat oleh'], ',', '"', '');

            $query->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $t) {
                    fputcsv($out, [
                        $t->transaction_date->toDateString(),
                        $t->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                        self::safe($t->category?->name ?? 'Tanpa kategori'),
                        self::safe($t->wallet),
                        self::safe((string) $t->note),
                        $t->amount,
                        $t->type === 'income' ? $t->amount : -$t->amount,
                        $t->source,
                        self::safe($t->user?->name ?? ''),
                    ], ',', '"', '');
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private static function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
