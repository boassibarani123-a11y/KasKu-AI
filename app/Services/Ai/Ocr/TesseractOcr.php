<?php

namespace App\Services\Ai\Ocr;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/** OCR lokal memakai binary Tesseract (`tesseract gambar stdout -l ind+eng`). */
class TesseractOcr implements OcrEngine
{
    public function enabled(): bool
    {
        return true;
    }

    public function extract(string $absolutePath): ?string
    {
        $result = Process::timeout((int) config('ai.ocr.timeout'))->run([
            config('ai.ocr.tesseract_path'), $absolutePath, 'stdout', '-l', config('ai.ocr.tesseract_lang'),
        ]);

        if (! $result->successful()) {
            Log::warning('Tesseract gagal', ['error' => mb_substr($result->errorOutput(), 0, 300)]);

            return null;
        }

        $text = trim($result->output());

        return $text === '' ? null : $text;
    }
}
