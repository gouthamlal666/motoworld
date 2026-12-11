<?php

namespace App\Support;

class Money
{
    /** £1,234 — or £1,234.50 when there are pence (or $pence is forced). */
    public static function gbp(float|int|string|null $amount, bool $pence = false): string
    {
        $amount = (float) $amount;
        $hasPence = $pence || round($amount - floor($amount), 2) > 0;
        $formatted = number_format(abs($amount), $hasPence ? 2 : 0);

        return ($amount < 0 ? '−' : '').'£'.$formatted;
    }

    public static function round(float|int|string|null $amount): float
    {
        return round((float) $amount, 2);
    }
}
