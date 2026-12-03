<?php

namespace App\Services\Ai;

use App\Models\Wallet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Mengubah kalimat seperti "catat makan siang 25rb pakai gopay" menjadi DRAF transaksi.
 * Deterministik (tanpa model) dan tidak pernah menyimpan apa pun: user tetap menekan Simpan di formulir.
 */
class TransactionDraftParser
{
    private const COMMAND = '/^(tolong\s+|tlg\s+|bantu\s+)?(catat|catet|catatkan|tambah|tambahkan|input|masukkan|masukin|simpan|rekam)\b/iu';

    private const STORY = '/^(\d{1,2} hari (yang )?lalu|tadi|barusan|habis|abis|baru|kemarin|td|hari ini)\b|^(beli|bayar|jajan|makan|ngopi|isi bensin|gajian|dapat|dapet|terima|nerima|dikasih)\b/iu';

    private const INCOME = '/\b(gaji|gajian|terima|diterima|nerima|dapat|dapet|dikasih|dikirim(in)?|masuk|pemasukan|bonus|thr|honor|fee|komisi|jual|jualan|untung|uang saku|kiriman|cashback|refund)\b/iu';

    private const AMOUNT = '/(?:rp\.?\s*)?(\d{1,3}(?:[.,]\d{3})+|\d+(?:[.,]\d+)?)\s*(rb|ribu|rbu|k|jt|juta|jeti)?(?![\w.,]*\d)/iu';

    /** Apakah pesan jelas-jelas permintaan mencatat (bisa dijawab tanpa model)? */
    public function looksLikeRecord(string $text): bool
    {
        $text = trim($text);
        if (preg_match(self::COMMAND, $text)) {
            return true;
        }

        return ! str_contains($text, '?') && preg_match(self::STORY, $text) && $this->amount($text) !== null;
    }

    /**
     * @return array{type: string, amount: int, note: string, transaction_date: string, wallet: ?string}|null
     *                                                                                                        null bila nominal tidak ditemukan
     */
    public function parse(string $text): ?array
    {
        $text = Str::squish(mb_substr($text, 0, 300));
        $amount = $this->amount($text);
        if ($amount === null) {
            return null;
        }

        $type = preg_match(self::INCOME, $text) ? 'income' : 'expense';
        $date = $this->date($text);
        [$wallet, $text] = $this->wallet($text);

        return [
            'type' => $type,
            'amount' => $amount,
            'note' => $this->note($text, $type),
            'transaction_date' => $date->toDateString(),
            'wallet' => $wallet,
        ];
    }

    public function amount(string $text): ?int
    {
        return $this->matchAmount($text)[0] ?? null;
    }

    /** @return array{0: int, 1: string}|null nominal dan potongan teks asalnya */
    private function matchAmount(string $text): ?array
    {
        if (! preg_match_all(self::AMOUNT, $text, $matches, PREG_SET_ORDER)) {
            return null;
        }

        foreach ($matches as $m) {
            $number = $m[1];
            $unit = strtolower($m[2] ?? '');
            $multiplier = match ($unit) {
                'rb', 'ribu', 'rbu', 'k' => 1_000,
                'jt', 'juta', 'jeti' => 1_000_000,
                default => 1,
            };

            if ($multiplier > 1 && preg_match('/^\d+[.,]\d{1,2}$/', $number)) {
                $value = (float) str_replace(',', '.', $number); // 1,5jt
            } else {
                $value = (float) preg_replace('/[.,]/', '', $number); // 25.000 / 25000
            }

            $amount = (int) round($value * $multiplier);
            // Angka kecil tanpa satuan biasanya bukan nominal (mis. "2 porsi").
            if ($amount >= 100 && $amount <= 999_999_999_999) {
                return [$amount, $m[0]];
            }
        }

        return null;
    }

    private function date(string $text): Carbon
    {
        $lower = mb_strtolower($text);
        if (preg_match('/\b(\d{1,2}) hari (yang )?lalu\b/u', $lower, $m)) {
            return now()->subDays(min(60, (int) $m[1]))->startOfDay();
        }
        if (str_contains($lower, 'kemarin lusa')) {
            return now()->subDays(2)->startOfDay();
        }
        if (preg_match('/\b(kemarin|kemaren|kmrn|kmarin)\b/u', $lower)) {
            return now()->subDay()->startOfDay();
        }

        return now()->startOfDay();
    }

    /** @return array{0: ?string, 1: string} */
    private function wallet(string $text): array
    {
        foreach (Wallet::suggestions() as $name) {
            $pattern = '/\s*\b(pakai|pake|pk|via|lewat|dari|dengan|dgn|ke)?\s*'.preg_quote($name, '/').'\b/iu';
            if (preg_match($pattern, $text)) {
                return [$name, (string) preg_replace($pattern, ' ', $text, 1)];
            }
        }

        return [null, $text];
    }

    private function note(string $text, string $type): string
    {
        $note = preg_replace('/\b(kemarin lusa|\d{1,2} hari (yang )?lalu)\b/iu', ' ', $text);
        if ($match = $this->matchAmount($note)) {
            $note = Str::replaceFirst($match[1], ' ', $note); // hanya potongan nominal; angka lain (mis. "2 porsi") tetap
        }
        $note = preg_replace(self::COMMAND, ' ', trim($note));
        $note = preg_replace('/\b(tolong|dong|donk|ya|yah|ya\b|aku|saya|gue|gw|tadi|td|barusan|habis|abis|baru|hari ini|kemarin lusa|kemarin|kemaren|kmrn|\d{1,2} hari (yang )?lalu|'
            .'pengeluaran|pemasukan|transaksi|sebesar|seharga|senilai|harganya|total|rp\.?|rupiah|nya)\b/iu', ' ', $note);
        $note = preg_replace('/^\s*(untuk|buat|utk|bwt|sebagai|yaitu|:|-)\s+/iu', '', Str::squish($note));
        $note = trim(Str::squish($note), " \t\n.,;:!-");

        if (mb_strlen($note) < 2) {
            return $type === 'income' ? 'Pemasukan' : 'Pengeluaran';
        }

        return Str::ucfirst(Str::limit($note, 100, ''));
    }
}
