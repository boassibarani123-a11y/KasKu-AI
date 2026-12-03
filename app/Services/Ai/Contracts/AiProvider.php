<?php

namespace App\Services\Ai\Contracts;

/**
 * Satu-satunya pintu ke model bahasa. Panggilan bersifat stateless: tidak ada tool,
 * shell, browsing, atau memori antar-user. Data pengguna selalu dikirim sebagai DATA,
 * terpisah dari instruksi sistem. Semua method mengembalikan array yang sudah divalidasi
 * skema, atau melempar AiUnavailableException / AiInvalidResponseException.
 */
interface AiProvider
{
    /**
     * @param  list<string>  $categoryNames
     * @return array{category: string, confidence: float}
     */
    public function categorize(string $description, string $type, array $categoryNames): array;

    /**
     * @return array{merchant: ?string, total: ?int, date: ?string}
     */
    public function extractReceipt(string $ocrText): array;

    /**
     * @param  array<string, mixed>  $aggregates  ringkasan agregat anonim satu workspace
     * @return array{insight: string, tips: list<string>}
     */
    public function summarize(array $aggregates): array;

    /**
     * @param  array<string, mixed>  $aggregates
     * @param  list<array{role: string, content: string}>  $history  percakapan workspace ini saja
     * @param  (callable(string): void)|null  $onPartial  menerima potongan jawaban selama model masih menulis
     * @return array{jenis: string, answer: string}
     */
    public function chat(array $aggregates, array $history, string $question, ?callable $onPartial = null): array;

    public function name(): string;

    public function model(): string;
}
