<?php

namespace App\Services\Import;

use Illuminate\Support\Carbon;
use Throwable;

/**
 * Parser nominal & tanggal gaya mutasi bank Indonesia.
 */
class ValueParser
{
    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
        'agu' => 8, 'agt' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12,
    ];

    /**
     * "1.250.000,00" | "1,250,000.00" | "-47500" | "(25.000)" | "50,000.00 DB" | "Rp 12.000 CR"
     *
     * @return array{amount: int, sign: int|null}|null sign: -1 keluar, 1 masuk, null tidak diketahui
     */
    public static function amount(?string $raw): ?array
    {
        $text = strtoupper(trim((string) $raw));
        if ($text === '' || $text === '-') {
            return null;
        }

        $sign = null;
        if (preg_match('/\b(DB|DR|D|DEBET|DEBIT)\s*$/', $text)) {
            $sign = -1;
        } elseif (preg_match('/\b(CR|K|KREDIT|CREDIT)\s*$/', $text)) {
            $sign = 1;
        }
        if (str_starts_with($text, '-') || (str_starts_with($text, '(') && str_ends_with($text, ')')) || str_contains($text, '-RP')) {
            $sign = -1;
        } elseif (str_starts_with($text, '+')) {
            $sign = 1;
        }

        $number = preg_replace('/[^0-9.,]/', '', $text);
        if ($number === '' || ! preg_match('/\d/', $number)) {
            return null;
        }

        $value = self::toNumber($number);
        if ($value === null) {
            return null;
        }

        $amount = (int) round($value);

        return $amount > 0 && $amount <= 999_999_999_999 ? ['amount' => $amount, 'sign' => $sign] : null;
    }

    /**
     * Aturan pemisah:
     * - ada "." dan "," → yang terakhir desimal bila diikuti 1–2 digit;
     * - satu jenis, muncul >1 kali → ribuan ("1.250.000");
     * - satu jenis, sekali → ribuan bila diikuti tepat 3 digit ("25.000"), selain itu desimal ("12,50").
     */
    private static function toNumber(string $number): ?float
    {
        $lastPos = max((int) strrpos($number, '.'), (int) strrpos($number, ','));
        $hasDot = str_contains($number, '.');
        $hasComma = str_contains($number, ',');

        if (! $hasDot && ! $hasComma) {
            return (float) $number;
        }

        $after = substr($number, $lastPos + 1);
        $before = substr($number, 0, $lastPos);
        $digitsBefore = preg_replace('/\D/', '', $before);

        if ($hasDot && $hasComma) {
            return strlen($after) <= 2
                ? (float) ($digitsBefore.'.'.$after)
                : (float) preg_replace('/\D/', '', $number);
        }

        $sep = $hasDot ? '.' : ',';
        if (substr_count($number, $sep) > 1 || strlen($after) === 3) {
            return (float) preg_replace('/\D/', '', $number);
        }

        return (float) (($digitsBefore === '' ? '0' : $digitsBefore).'.'.$after);
    }

    /**
     * Prioritas format Indonesia (hari dulu). Tanggal tanpa tahun ("01/12") memakai $fallbackYear.
     */
    public static function date(?string $raw, ?int $fallbackYear = null): ?string
    {
        $text = trim(preg_replace('/\s+/', ' ', (string) $raw));
        if ($text === '' || strtoupper($text) === 'PEND') {
            return null;
        }
        $text = preg_replace('/[T ]\d{1,2}:\d{2}(:\d{2})?.*$/', '', $text); // buang jam

        try {
            if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $text, $m)) {
                return self::make((int) $m[1], (int) $m[2], (int) $m[3]);
            }
            if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{2,4})$/', $text, $m)) {
                $year = (int) $m[3] < 100 ? 2000 + (int) $m[3] : (int) $m[3];

                return self::make($year, (int) $m[2], (int) $m[1]);
            }
            if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})$/', $text, $m)) {
                return self::make($fallbackYear ?? (int) now()->year, (int) $m[2], (int) $m[1]);
            }
            if (preg_match('/^(\d{1,2})[ -]([a-z]{3})[a-z]*[ -](\d{2,4})$/i', $text, $m) && isset(self::MONTHS[strtolower($m[2])])) {
                $year = (int) $m[3] < 100 ? 2000 + (int) $m[3] : (int) $m[3];

                return self::make($year, self::MONTHS[strtolower($m[2])], (int) $m[1]);
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    private static function make(int $y, int $m, int $d): ?string
    {
        if (! checkdate($m, $d, $y) || $y < 2000 || $y > (int) now()->year + 1) {
            return null;
        }

        return Carbon::createFromDate($y, $m, $d)->toDateString();
    }
}
