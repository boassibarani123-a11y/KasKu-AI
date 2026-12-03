<?php

namespace App\Services\Ai\Ocr;

class NullOcr implements OcrEngine
{
    public function enabled(): bool
    {
        return false;
    }

    public function extract(string $absolutePath): ?string
    {
        return null;
    }
}
