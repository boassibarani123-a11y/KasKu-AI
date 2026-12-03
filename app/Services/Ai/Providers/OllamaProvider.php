<?php

namespace App\Services\Ai\Providers;

use App\Services\Ai\AiUnavailableException;
use Illuminate\Http\Client\Response;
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
        $response = $this->request($system, $messages, false);

        return (string) $response->json('choices.0.message.content', '');
    }

    /**
     * Streaming SSE (OpenAI-compatible): setiap potongan teks diteruskan ke $onDelta(teks lengkap sejauh ini).
     */
    protected function stream(string $system, array $messages, callable $onDelta): string
    {
        $body = $this->request($system, $messages, true)->toPsrResponse()->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }
        $buffer = '';
        $text = '';

        try {
            while (! $body->eof()) {
                $buffer .= $body->read(1024);

                while (($pos = strpos($buffer, "\n")) !== false) {
                    $line = trim(substr($buffer, 0, $pos));
                    $buffer = substr($buffer, $pos + 1);

                    if (! str_starts_with($line, 'data:')) {
                        continue;
                    }
                    $payload = trim(substr($line, 5));
                    if ($payload === '[DONE]') {
                        break 2;
                    }

                    $delta = json_decode($payload, true)['choices'][0]['delta']['content'] ?? '';
                    if ($delta !== '') {
                        $text .= $delta;
                        $onDelta($text);
                    }
                }
            }
        } catch (Throwable $e) {
            throw new AiUnavailableException('Streaming Ollama terputus: '.$e->getMessage(), previous: $e);
        }

        // Server yang mengabaikan "stream" membalas JSON biasa sekaligus.
        if ($text === '' && ($full = json_decode(trim($buffer), true)['choices'][0]['message']['content'] ?? '') !== '') {
            $text = $full;
            $onDelta($text);
        }

        return $text;
    }

    private function request(string $system, array $messages, bool $stream): Response
    {
        try {
            $request = Http::acceptJson()->timeout((int) config('ai.timeout'))->connectTimeout(5);

            if ($stream) {
                $request = $request->withOptions(['stream' => true]);
            }
            if ($key = config('ai.ollama.api_key')) {
                $request = $request->withToken($key);
            }

            $response = $request->post(config('ai.ollama.base_url').'/chat/completions', [
                'model' => $this->model(),
                'messages' => array_merge([['role' => 'system', 'content' => $system]], $messages),
                'temperature' => 0.2,
                'max_tokens' => (int) config('ai.max_output_tokens'),
                'response_format' => ['type' => 'json_object'],
                'stream' => $stream,
            ]);
        } catch (Throwable $e) {
            throw new AiUnavailableException('Ollama tidak dapat dihubungi: '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new AiUnavailableException('Ollama mengembalikan HTTP '.$response->status());
        }

        return $response;
    }
}
