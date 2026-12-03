<?php

namespace App\Services\Ai\Providers;

use App\Services\Ai\AiUnavailableException;

/** AI_DRIVER=none: semua fitur AI menurun dengan halus, aplikasi tetap berfungsi. */
class NullProvider extends JsonModelProvider
{
    public function name(): string
    {
        return 'none';
    }

    public function model(): string
    {
        return '-';
    }

    protected function send(string $system, array $messages): string
    {
        throw new AiUnavailableException('AI dinonaktifkan (AI_DRIVER=none).');
    }
}
