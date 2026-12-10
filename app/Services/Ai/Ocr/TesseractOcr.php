<?php

namespace App\Services\Ai\Ocr;

use App\Services\Ai\ReceiptHeuristics;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * OCR lokal memakai binary Tesseract.
 *
 * Foto struk dari HP sering kecil, gelap, atau miring, jadi gambar disiapkan dulu (diperbesar, abu-abu,
 * kontras dinormalisasi) lalu dibaca beberapa kali dengan mode tata letak berbeda. Hasil yang paling
 * "mirip struk" (ada total, tanggal, nama toko, banyak baris harga) dipakai. Bila semua lemah, gambar
 * dicoba diputar 90°.
 */
class TesseractOcr implements OcrEngine
{
    /** Skor yang dianggap cukup: total + tanggal sudah terbaca, tidak perlu percobaan lain. */
    private const GOOD_ENOUGH = 6;

    public function __construct(private ReceiptImagePreparer $preparer, private ReceiptHeuristics $heuristics) {}

    public function enabled(): bool
    {
        return true;
    }

    public function extract(string $absolutePath): ?string
    {
        try {
            $variants = $this->preparer->prepare($absolutePath);

            // GD tidak bisa membaca file (format tak dikenal): serahkan langsung ke Tesseract.
            if ($variants === []) {
                return $this->run($absolutePath, 3);
            }

            $attempts = [
                [$variants['gray'], 4],        // kolom tunggal, ukuran teks bervariasi (cocok untuk struk)
                [$variants['normalized'], 4],  // foto gelap/pudar
                [$variants['gray'], 6],        // satu blok teks seragam
            ];

            $best = null;
            $bestScore = -1;
            foreach ($attempts as [$file, $psm]) {
                $text = $this->run($file, $psm);
                $score = $this->score($text);
                if ($score > $bestScore) {
                    [$best, $bestScore] = [$text, $score];
                }
                if ($bestScore >= self::GOOD_ENOUGH) {
                    return $best;
                }
            }

            // Mungkin foto miring 90° tanpa data orientasi.
            if ($bestScore < 3) {
                foreach ([90, -90] as $degrees) {
                    $rotated = $this->preparer->rotated($variants['gray'], $degrees);
                    $text = $rotated ? $this->run($rotated, 4) : null;
                    $score = $this->score($text);
                    if ($score > $bestScore) {
                        [$best, $bestScore] = [$text, $score];
                    }
                }
            }

            return $best;
        } finally {
            $this->preparer->cleanup();
        }
    }

    private function run(string $file, int $psm): ?string
    {
        $command = [
            config('ai.ocr.tesseract_path'), $file, 'stdout',
            '-l', config('ai.ocr.tesseract_lang'),
            '--psm', (string) $psm,
            '--dpi', '300',
            '-c', 'preserve_interword_spaces=1',
        ];

        if (filled($dir = config('ai.ocr.tessdata_dir'))) {
            array_push($command, '--tessdata-dir', $dir);
        }

        $result = Process::timeout((int) config('ai.ocr.timeout'))->run($command);

        if (! $result->successful()) {
            Log::warning('Tesseract gagal', ['error' => mb_substr($result->errorOutput(), 0, 300)]);

            return null;
        }

        $text = trim(preg_replace('/[ \t]{2,}/', ' ', $result->output()));

        return $text === '' ? null : $text;
    }

    private function score(?string $text): int
    {
        if ($text === null) {
            return -1;
        }

        $parsed = $this->heuristics->parse($text);
        $priceLines = preg_match_all('/\d{1,3}(?:[.,]\d{3})+/', $text);

        return ($parsed['total'] ? 4 : 0) + ($parsed['date'] ? 2 : 0) + ($parsed['merchant'] ? 1 : 0) + min(3, intdiv($priceLines, 2));
    }
}
