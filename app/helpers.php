<?php

use App\Support\Money;

if (! function_exists('rupiah')) {
    /** Format Rupiah: rupiah(1250000) => "Rp 1.250.000". */
    function rupiah(int|float|null $amount, bool $signed = false, ?string $type = null): string
    {
        $text = Money::rupiah(abs((float) $amount));

        if ($signed && $type !== null) {
            return ($type === 'income' ? '+' : '-').$text;
        }

        return ($amount < 0 ? '-' : '').$text;
    }
}
