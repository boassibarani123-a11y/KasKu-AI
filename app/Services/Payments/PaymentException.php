<?php

namespace App\Services\Payments;

use RuntimeException;

class PaymentException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 400)
    {
        parent::__construct($message);
    }

    public static function invalidSignature(): self
    {
        return new self('Signature tidak valid.', 403);
    }

    public static function orderNotFound(): self
    {
        return new self('Order tidak ditemukan.', 404);
    }

    public static function amountMismatch(): self
    {
        return new self('Nominal tidak cocok dengan order.', 422);
    }
}
