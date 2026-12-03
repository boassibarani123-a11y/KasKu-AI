<?php

namespace App\Support;

class Money
{
    /** Format Rupiah: "Rp 1.250.000". */
    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
