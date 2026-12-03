<?php

namespace App\Services\Ai\Providers;

use App\Services\Ai\AiUnavailableException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Driver untuk endpoint OpenAI-compatible (Ollama: http://host:11434/v1).
 */
class OllamaProvider extends JsonModelProvider
{
    public function name(): string
    {
        return 'ollama';
    }

    public function model(): string
    {
        return (string) config('ai.ollama.model');
    }

    protected function send(string $system, array $messages): string
    {
        try {
            $request = Http::acceptJson()->timeout((int) config('ai.timeout'))->connectTimeout(5);

            if ($key = config('ai.ollama.api_key')) {
                $request = $request->withToken($key);
            }

            $response = $request->post(config('ai.ollama.base_url').'/chat/completions', [
                'model' => $this->model(),
                'messages' => array_merge([['role' => 'system', 'content' => $system]], $messages),
                'temperature' => 0.2,
                'max_tokens' => (int) config('ai.max_output_tokens'),
                'response_format' => ['type' => 'json_object'],
                'stream' => false,
            ]);
        } catch (Throwable $e) {
            throw new AiUnavailableException('Ollama tidak dapat dihubungi: '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new AiUnavailableException('Ollama mengembalikan HTTP '.$response->status());
        }

        return (string) $response->json('choices.0.message.content', '');
    }
}
