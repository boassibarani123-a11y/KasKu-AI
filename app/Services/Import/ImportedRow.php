<?php

namespace App\Services\Import;

/**
 * Satu baris hasil baca sumber eksternal, sudah dinormalisasi.
 */
final class ImportedRow
{
    public bool $duplicate = false;

    public bool $repeatedInFile = false;

    public function __construct(
        public readonly int $index,
        public readonly ?string $date,          // Y-m-d
        public readonly string $description,
        public readonly int $amount,            // rupiah, selalu positif
        public readonly ?string $type,          // income | expense
        public readonly ?string $error = null,
    ) {}

    public function valid(): bool
    {
        return $this->error === null;
    }

    public function fingerprint(): string
    {
        return implode('|', [$this->date, $this->type, $this->amount]);
    }
}
