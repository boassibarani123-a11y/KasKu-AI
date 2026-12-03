<?php

namespace App\Services\Ai\Ocr;

interface OcrEngine
{
    public function enabled(): bool;

    /** Mengembalikan teks hasil OCR, atau null jika gagal/tidak terbaca. */
    public function extract(string $absolutePath): ?string;
}
