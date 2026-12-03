<?php

namespace App\Services\Ai;

/**
 * Parser cadangan teks struk tanpa AI (regex sederhana).
 */
class ReceiptHeuristics
{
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
        foreach (array_slice($lines, 0, 4) as $line) {
            if (preg_match('/[a-z]{3,}/i', $line) && ! preg_match('/(jl\.?|jalan|telp|npwp|\d{4,})/i', $line)) {
                return mb_substr($line, 0, 100);
            }
        }

        return null;
    }

    private function total(array $lines): ?int
    {
        $candidates = [];
        foreach ($lines as $line) {
            if (preg_match('/(grand\s*total|total\s*bayar|total\s*belanja|total|jumlah|tagihan)/i', $line)
                && ! preg_match('/(sub\s*total|kembali|tunai|cash|item|qty|diskon|ppn|pajak)/i', $line)
                && preg_match_all('/\d{1,3}(?:[.,]\d{3})+|\d{4,}/', $line, $m)) {
                $candidates[] = (int) preg_replace('/\D/', '', end($m[0]));
            }
        }

        return $candidates ? max($candidates) : null;
    }

    private function date(string $text): ?string
    {
        if (preg_match('/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2,4})\b/', $text, $m)) {
            $year = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];
            if (checkdate((int) $m[2], (int) $m[1], $year)) {
                return sprintf('%04d-%02d-%02d', $year, $m[2], $m[1]);
            }
        }

        return null;
    }
}
