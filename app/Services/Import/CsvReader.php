<?php

namespace App\Services\Import;

use RuntimeException;

/**
 * Membaca CSV mutasi: deteksi encoding (UTF-8/Windows-1252, BOM), pemisah (, ; tab |),
 * dan baris header (melewati baris info rekening di atasnya, seperti ekspor BCA).
 */
class CsvReader
{
    public const MAX_ROWS = 1000;

    /** @var list<string> */
    public array $header = [];

    /** @var list<list<string>> */
    public array $rows = [];

    public string $delimiter = ',';

    public bool $truncated = false;

    public static function fromPath(string $path): self
    {
        $content = @file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('File tidak bisa dibaca.');
        }

        return (new self)->parse($content);
    }

    public function parse(string $content): self
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $content = str_replace(["\r\n", "\r"], "\n", $content);

        $lines = array_values(array_filter(explode("\n", $content), fn ($l) => trim($l) !== ''));
        if (! $lines) {
            throw new RuntimeException('File kosong.');
        }

        $this->delimiter = $this->detectDelimiter(array_slice($lines, 0, 30));
        $table = array_map(fn ($line) => array_map(fn ($c) => trim((string) $c), str_getcsv($line, $this->delimiter, '"', '')), $lines);

        $headerIndex = $this->detectHeader($table);
        $width = count($table[$headerIndex]);
        $this->header = array_map(fn ($h, $i) => $h !== '' ? mb_substr($h, 0, 60) : 'Kolom '.($i + 1), $table[$headerIndex], array_keys($table[$headerIndex]));

        foreach (array_slice($table, $headerIndex + 1) as $row) {
            if (count(array_filter($row, fn ($c) => $c !== '')) < 2) {
                continue; // baris kosong / ringkasan saldo
            }
            if (count($this->rows) >= self::MAX_ROWS) {
                $this->truncated = true;
                break;
            }
            $this->rows[] = array_pad(array_slice($row, 0, $width), $width, '');
        }

        if (! $this->rows) {
            throw new RuntimeException('Tidak ada baris data di bawah header.');
        }

        return $this;
    }

    private function detectDelimiter(array $lines): string
    {
        $best = ',';
        $bestScore = -1;
        foreach ([',', ';', "\t", '|'] as $d) {
            $counts = array_map(fn ($l) => count(str_getcsv($l, $d, '"', '')), $lines);
            $freq = array_count_values($counts);
            arsort($freq);
            $mode = array_key_first($freq);
            $score = $mode > 1 ? $freq[$mode] * 10 + $mode : 0;
            if ($score > $bestScore) {
                [$best, $bestScore] = [$d, $score];
            }
        }

        return $best;
    }

    /** Header = baris pertama yang lebarnya sama dengan lebar mayoritas baris dan berisi teks (bukan angka). */
    private function detectHeader(array $table): int
    {
        $widths = array_map('count', $table);
        $freq = array_count_values($widths);
        arsort($freq);
        $mode = array_key_first($freq);

        foreach (array_slice($table, 0, 20, true) as $i => $row) {
            if (count($row) === $mode && count(array_filter($row, fn ($c) => $c !== '' && ! preg_match('/^[\d.,\/\- ]+$/', $c))) >= 2) {
                return $i;
            }
        }

        return 0;
    }
}
