<?php

namespace App\Support;

class UkFormat
{
    /** Normalise a UK postcode to "AA9A 9AA" form. */
    public static function postcode(?string $value): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $value));

        return strlen($clean) > 3 ? substr($clean, 0, -3).' '.substr($clean, -3) : $clean;
    }

    public static function isPostcode(?string $value): bool
    {
        return (bool) preg_match('/^(GIR 0AA|[A-PR-UWYZ][A-HK-Y]?\d[A-Z\d]? \d[ABD-HJLNP-UW-Z]{2})$/', self::postcode($value));
    }

    public static function registration(?string $value): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $value));
        // Current-style plates: AB12CDE -> AB12 CDE
        if (preg_match('/^([A-Z]{2}\d{2})([A-Z]{3})$/', $clean, $m)) {
            return "{$m[1]} {$m[2]}";
        }

        return $clean;
    }

    public static function isPhone(?string $value): bool
    {
        $digits = preg_replace('/[^\d+]/', '', (string) $value);
        if (str_starts_with($digits, '+44')) {
            $digits = '0'.substr($digits, 3);
        }

        return (bool) preg_match('/^0\d{9,10}$/', $digits);
    }

    public static function phone(?string $value): string
    {
        return trim(preg_replace('/[^\d+ ]/', '', (string) $value));
    }
}
