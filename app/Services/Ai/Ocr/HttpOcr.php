<?php

namespace App\Services\Ai\Ocr;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Layanan OCR terpisah (mis. PaddleOCR di container). Kontrak:
 * POST multipart field "image" -> {"text": "..."}.
 */
class HttpOcr implements OcrEngine
{
    public function enabled(): bool
    {
        return filled(config('ai.ocr.http_url'));
    }

    public function extract(string $absolutePath): ?string
    {
        try {
            $response = Http::timeout((int) config('ai.ocr.timeout'))
                ->attach('image', file_get_contents($absolutePath), basename($absolutePath))
                ->post(config('ai.ocr.http_url'));
        } catch (Throwable $e) {
            Log::warning('Layanan OCR tidak dapat dihubungi', ['error' => $e->getMessage()]);

            return null;
        }

        $text = trim((string) $response->json('text', ''));

        return $response->successful() && $text !== '' ? $text : null;
    }
}
