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

if (! function_exists('rupiah_short')) {
    /** Ringkas gaya Indonesia: 87000 => "Rp 87 rb", 2450000 => "Rp 2,45 jt", 1,2 M. */
    function rupiah_short(int|float|null $amount): string
    {
        $n = abs((float) $amount);
        [$div, $unit] = match (true) {
            $n >= 1_000_000_000 => [1_000_000_000, 'M'],
            $n >= 1_000_000 => [1_000_000, 'jt'],
            $n >= 1_000 => [1_000, 'rb'],
            default => [1, ''],
        };
        $value = rtrim(rtrim(number_format($n / $div, $div === 1 ? 0 : 2, ',', '.'), '0'), ',');

        return trim(($amount < 0 ? '-' : '').'Rp '.$value.' '.$unit);
    }
}
