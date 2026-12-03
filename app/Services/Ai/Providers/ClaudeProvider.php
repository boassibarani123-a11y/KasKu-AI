<?php

namespace App\Services\Ai\Providers;

use App\Services\Ai\AiUnavailableException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Driver opsional Anthropic Messages API. Tanpa tools; system prompt terpisah dari data.
 */
class ClaudeProvider extends JsonModelProvider
{
    public function name(): string
    {
        return 'claude';
    }

    public function model(): string
    {
        return (string) config('ai.claude.model');
    }

    protected function send(string $system, array $messages): string
    {
        $key = config('ai.claude.api_key');
        if (! $key) {
            throw new AiUnavailableException('ANTHROPIC_API_KEY belum diisi.');
        }

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('ai.timeout'))
                ->connectTimeout(5)
                ->withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])
                ->post(config('ai.claude.base_url').'/messages', [
                    'model' => $this->model(),
                    'max_tokens' => (int) config('ai.max_output_tokens'),
                    'temperature' => 0.2,
                    'system' => $system,
                    'messages' => $messages,
                ]);
        } catch (Throwable $e) {
            throw new AiUnavailableException('Claude tidak dapat dihubungi: '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new AiUnavailableException('Claude mengembalikan HTTP '.$response->status());
        }

        return collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');
    }
}
