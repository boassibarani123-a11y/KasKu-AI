<?php

namespace App\Services\Ai;

/**
 * Parser teks struk tanpa AI (regex). Dibuat tahan terhadap salah baca OCR:
 * - total dipilih lewat "voting" antara baris Total, Subtotal, dan pembayaran non-tunai,
 * - tanggal angka (10/05/2019) maupun nama bulan Indonesia/Inggris (10 Mei 2019, 10 May 19),
 * - nama toko dibersihkan dari tanda baca sisa OCR dan baris alamat dilewati.
 */
class ReceiptHeuristics
{
    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'peb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'mei' => 5, 'jun' => 6, 'jul' => 7,
        'aug' => 8, 'agu' => 8, 'agt' => 8, 'ags' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'nop' => 11,
        'dec' => 12, 'des' => 12,
    ];

    private const MONEY = '/(?<![\d.,])(\d{1,3}(?:[.,]\d{3})+|\d{4,7})(?:[.,]\d{2})?(?![\d.,]*\d)/';

    public function parse(string $text): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: [])));

        return [
            'merchant' => $this->merchant($lines),
            'total' => $this->total($lines),
            'date' => $this->date($text),
        ];
    }

    private function merchant(array $lines): ?string
    {
        foreach (array_slice($lines, 0, 6) as $line) {
            $clean = trim(preg_replace('/^[^\pL\d]+|[^\pL\d.)&\']+$/u', '', $line));
            if (mb_strlen($clean) < 3 || ! preg_match('/\pL{3,}/u', $clean)) {
                continue;
            }
            if (preg_match('/\b(jl|jln|jalan|ruko|blok|kel|kec|kota|telp|tlp|phone|npwp|www|http|kasir|cashier|check|struk|no\.?)\b|\.com|\d{4,}/i', $clean)) {
                continue;
            }
            // Baris kebanyakan simbol/angka biasanya hasil OCR yang rusak.
            if (preg_match_all('/\pL/u', $clean) < mb_strlen($clean) * 0.6) {
                continue;
            }

            return mb_substr($clean, 0, 100);
        }

        return null;
    }

    private function total(array $lines): ?int
    {
        $primary = [];   // baris Total/Grand total/Jumlah/Tagihan
        $support = [];   // Subtotal & pembayaran non-tunai: nilainya biasanya sama dengan total
        $bare = [];      // baris yang isinya hanya nominal (label tidak terbaca, mis. foto buram)

        foreach ($lines as $line) {
            $amount = $this->lastAmount($line);
            if ($amount === null) {
                continue;
            }

            if (preg_match('/^[^\pL\d]*(rp\.?)?\s*[\d.,]+\s*[^\pL\d]*$/iu', $line)) {
                $bare[] = $amount;
            }

            if (preg_match('/(sub\s*-?\s*total)/i', $line)) {
                $support[] = $amount;
            } elseif (preg_match('/(grand\s*total|total|jumlah|tagihan|amount\s*due|harus\s*dibayar)/i', $line)
                && ! preg_match('/(kembali|change|tunai|cash|item|qty|diskon|disc|hemat|ppn|pajak|tax|poin|point)/i', $line)) {
                $primary[] = $amount;
            } elseif (preg_match('/(payment|bayar|debit|kredit|credit|kartu|card|qris|gopay|ovo|dana|shopeepay|edc|bca|bri|bni|mandiri)/i', $line)
                && ! preg_match('/(kembali|change|tunai|cash)/i', $line)) {
                $support[] = $amount;
            }
        }

        if ($primary === [] && $support === []) {
            // Total, subtotal, dan pembayaran di struk biasanya bernilai sama: nominal yang berulang = total.
            $repeated = array_filter(array_count_values($bare), fn ($count) => $count >= 2);
            if ($repeated === []) {
                return null;
            }
            arsort($repeated);

            return (int) array_key_first($repeated);
        }

        // Nilai yang paling sering muncul di antara total + pendukung menang; seri -> total terbesar.
        $votes = array_count_values(array_merge($primary, $support));
        $pool = $primary !== [] ? array_unique($primary) : array_unique($support);
        usort($pool, fn ($a, $b) => [$votes[$b], $b] <=> [$votes[$a], $a]);

        return $pool[0];
    }

    private function lastAmount(string $line): ?int
    {
        if (! preg_match_all(self::MONEY, $line, $m)) {
            return null;
        }
        $value = (int) preg_replace('/\D/', '', end($m[1]));

        return $value >= 100 ? $value : null;
    }

    private function date(string $text): ?string
    {
        // OCR sering membaca 0 sebagai O/D di bagian angka tanggal.
        $digit = '[0-9ODo]';

        // 10/05/2019, 10-05-19, 10.05.2019
        if (preg_match('/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4}|\d{2})\b/', $text, $m)
            && ($date = $this->make((int) $m[3], (int) $m[2], (int) $m[1]))) {
            return $date;
        }

        // 2019-05-10
        if (preg_match('/\b(20\d{2})[\/\-.](\d{1,2})[\/\-.](\d{1,2})\b/', $text, $m)
            && ($date = $this->make((int) $m[1], (int) $m[2], (int) $m[3]))) {
            return $date;
        }

        $month = implode('|', array_keys(self::MONTHS));

        // 10 May 19, 10 Mei 2019, 10-Mei-2019, 10 Agustus 2024
        if (preg_match('/(?<![\pL\d])('.$digit.'{1,2})[\s\-.\/]*('.$month.')\pL*\.?[\s\-.\/,]*(\d{4}|\d{2})(?!\d)/iu', $text, $m)
            && ($date = $this->make((int) $m[3], self::MONTHS[strtolower($m[2])], $this->digits($m[1])))) {
            return $date;
        }

        // May 10, 2019
        if (preg_match('/(?<!\pL)('.$month.')\pL*\.?\s+('.$digit.'{1,2}),?\s+(\d{4})(?!\d)/iu', $text, $m)
            && ($date = $this->make((int) $m[3], self::MONTHS[strtolower($m[1])], $this->digits($m[2])))) {
            return $date;
        }

        return null;
    }

    private function digits(string $value): int
    {
        return (int) strtr($value, ['O' => '0', 'o' => '0', 'D' => '0']);
    }

    private function make(int $year, int $month, int $day): ?string
    {
        $year = $year < 100 ? 2000 + $year : $year;

        return $year >= 2000 && $year <= (int) date('Y') + 1 && checkdate($month, $day, $year)
            ? sprintf('%04d-%02d-%02d', $year, $month, $day)
            : null;
    }
}
