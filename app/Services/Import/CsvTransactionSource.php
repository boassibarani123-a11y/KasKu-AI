<?php

namespace App\Services\Import;

use App\Services\Import\Contracts\TransactionSource;

/**
 * Sumber CSV dengan pemetaan kolom dari user.
 *
 * Mapping: date, description, amount (satu kolom, tanda +/-/DB/CR) ATAU debit + credit (dua kolom),
 * type (opsional: kolom berisi DB/CR/masuk/keluar), positive_as (arti nominal positif tanpa penanda).
 */
class CsvTransactionSource implements TransactionSource
{
    public const KEYWORDS = [
        'date' => ['tanggal', 'tgl', 'date', 'waktu', 'tanggal transaksi', 'posting'],
        'description' => ['keterangan', 'deskripsi', 'description', 'berita', 'uraian', 'catatan', 'detail', 'remark', 'transaksi', 'merchant', 'nama'],
        'amount' => ['nominal', 'jumlah', 'amount', 'mutasi', 'nilai', 'total'],
        'debit' => ['debet', 'debit', 'keluar', 'pengeluaran', 'db'],
        'credit' => ['kredit', 'credit', 'masuk', 'pemasukan', 'cr'],
        'type' => ['tipe', 'type', 'jenis', 'db/cr', 'd/k'],
    ];

    public function __construct(private CsvReader $csv, private array $mapping) {}

    public function sourceKey(): string
    {
        return 'import';
    }

    /**
     * Tebak pemetaan dari nama header.
     *
     * @param  list<string>  $header
     */
    public static function guessMapping(array $header): array
    {
        $lower = array_map(fn ($h) => mb_strtolower(trim($h)), $header);
        $find = function (string $field, array $exclude = []) use ($lower) {
            foreach (self::KEYWORDS[$field] as $keyword) {
                foreach ($lower as $i => $h) {
                    if (! in_array($i, $exclude, true) && ($h === $keyword || str_contains($h, $keyword))) {
                        return $i;
                    }
                }
            }

            return null;
        };

        $date = $find('date');
        $description = $find('description', array_filter([$date], fn ($v) => $v !== null));
        $taken = array_values(array_filter([$date, $description], fn ($v) => $v !== null));
        $debit = $find('debit', $taken);
        $credit = $find('credit', array_merge($taken, array_filter([$debit], fn ($v) => $v !== null)));
        $amount = ($debit !== null && $credit !== null) ? null : $find('amount', $taken);
        $type = $find('type', array_values(array_filter(array_merge($taken, [$amount, $debit, $credit]), fn ($v) => $v !== null)));

        return [
            'date' => $date ?? 0,
            'description' => $description ?? 1,
            'amount' => ($debit !== null && $credit !== null) ? null : ($amount ?? 2),
            'debit' => ($debit !== null && $credit !== null) ? $debit : null,
            'credit' => ($debit !== null && $credit !== null) ? $credit : null,
            'type' => $type,
            'positive_as' => 'income',
        ];
    }

    public function rows(): array
    {
        $m = $this->mapping;
        $year = (int) now()->year;
        $out = [];

        foreach ($this->csv->rows as $i => $row) {
            $cell = fn (?int $col) => $col === null ? '' : ($row[$col] ?? '');
            $description = mb_substr(trim(preg_replace('/\s+/', ' ', $cell($m['description']))), 0, 255);
            $date = ValueParser::date($cell($m['date']), $year);

            [$amount, $type] = $this->amountAndType($cell);

            $error = match (true) {
                $date === null => 'Tanggal tidak terbaca',
                $amount === null => 'Nominal tidak terbaca',
                default => null,
            };

            $out[] = new ImportedRow($i, $date, $description, $amount ?? 0, $type, $error);
        }

        return $out;
    }

    /** @return array{0: int|null, 1: string|null} */
    private function amountAndType(callable $cell): array
    {
        $m = $this->mapping;

        if ($m['debit'] !== null && $m['credit'] !== null) {
            $debit = ValueParser::amount($cell($m['debit']));
            $credit = ValueParser::amount($cell($m['credit']));
            if ($debit) {
                return [$debit['amount'], 'expense'];
            }

            return $credit ? [$credit['amount'], 'income'] : [null, null];
        }

        $parsed = ValueParser::amount($cell($m['amount']));
        if (! $parsed) {
            return [null, null];
        }

        $sign = $parsed['sign'];
        if ($m['type'] !== null) {
            $flag = mb_strtolower($cell($m['type']));
            if (preg_match('/\b(db|dr|d|debet|debit|keluar|out|pengeluaran)\b/', $flag)) {
                $sign = -1;
            } elseif (preg_match('/\b(cr|k|kredit|credit|masuk|in|pemasukan)\b/', $flag)) {
                $sign = 1;
            }
        }
        $sign ??= ($m['positive_as'] === 'expense' ? -1 : 1);

        return [$parsed['amount'], $sign < 0 ? 'expense' : 'income'];
    }
}
