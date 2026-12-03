<?php

namespace App\Services\Ai;

use App\Services\Ai\Ocr\OcrEngine;

class AiStatus
{
    public function __construct(private OcrEngine $ocr) {}

    public function enabled(): bool
    {
        return config('ai.driver') !== 'none';
    }

    public function ocrEnabled(): bool
    {
        return $this->ocr->enabled();
    }
}
