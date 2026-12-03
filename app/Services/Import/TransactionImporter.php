<?php

namespace App\Services\Import;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Ai\CategorySuggester;
use App\Services\Import\Contracts\TransactionSource;
use Illuminate\Support\Facades\DB;

/**
 * Deteksi duplikat + simpan transaksi dari sumber apa pun (CSV sekarang, aggregator bank nanti).
 *
 * Duplikat = sudah ada transaksi di workspace dengan tanggal, tipe, dan nominal sama, serta catatan
 * yang sama/mirip (setelah dinormalisasi). Kategori diisi dari aturan/koreksi tanpa memanggil model,
 * agar impor ratusan baris tidak menghabiskan kuota AI.
 */
class TransactionImporter
{
    public function __construct(private CategorySuggester $suggester) {}

    /** @return list<ImportedRow> */
    public function preview(TransactionSource $source): array
    {
        $rows = $source->rows();
        $valid = array_filter($rows, fn (ImportedRow $r) => $r->valid());
        if (! $valid) {
            return $rows;
        }

        $dates = array_map(fn ($r) => $r->date, $valid);
        $existing = Transaction::query()
            ->whereBetween('transaction_date', [min($dates), max($dates)])
            ->get(['transaction_date', 'type', 'amount', 'note'])
            ->groupBy(fn ($t) => implode('|', [$t->transaction_date->toDateString(), $t->type, $t->amount]));

        $seen = [];
        foreach ($valid as $row) {
            $key = $row->fingerprint();
            $note = CategorySuggester::normalize($row->description);

            $row->duplicate = isset($existing[$key]) && $existing[$key]->contains(function ($t) use ($note) {
                $other = CategorySuggester::normalize($t->note);

                return $other === $note || ($other !== '' && $note !== '' && (str_contains($other, $note) || str_contains($note, $other)));
            });

            $fileKey = $key.'|'.$note;
            $row->repeatedInFile = isset($seen[$fileKey]);
            $seen[$fileKey] = true;
        }

        return $rows;
    }

    /**
     * @param  list<int>  $selected  indeks baris yang dipilih user
     * @return array{imported: int, skipped: int}
     */
    public function import(TransactionSource $source, User $user, array $selected, string $wallet): array
    {
        $rows = $this->preview($source);
        $selected = array_flip($selected);
        $imported = 0;

        DB::transaction(function () use ($rows, $selected, $user, $wallet, $source, &$imported) {
            foreach ($rows as $row) {
                if (! isset($selected[$row->index]) || ! $row->valid()) {
                    continue;
                }

                $suggestion = $row->description !== '' ? $this->suggester->suggest($row->description, $row->type) : null;

                Transaction::create([
                    'user_id' => $user->id,
                    'type' => $row->type,
                    'amount' => $row->amount,
                    'transaction_date' => $row->date,
                    'note' => $row->description ?: null,
                    'wallet' => $wallet,
                    'source' => $source->sourceKey(),
                    'category_id' => $suggestion['category_id'] ?? null,
                    'categorized_by' => $suggestion ? 'rule' : null,
                ]);
                $imported++;
            }
        });

        return ['imported' => $imported, 'skipped' => count($rows) - $imported];
    }
}
