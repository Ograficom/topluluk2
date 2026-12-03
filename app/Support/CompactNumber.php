<?php

namespace App\Support;

/** Kısa sayı (yeni tasarım): 1.240 -> "1,2 B", 12.400 -> "12 B", 1.200.000 -> "1,2 M". */
final class CompactNumber
{
    public static function format(int|float|null $value): string
    {
        $n = (int) ($value ?? 0);

        return match (true) {
            $n >= 1_000_000 => self::trim(round($n / 1_000_000, 1)).' M',
            $n >= 10_000 => number_format(round($n / 1000), 0, ',', '.').' B',
            $n >= 1000 => self::trim(round($n / 1000, 1)).' B',
            default => (string) $n,
        };
    }

    private static function trim(float $value): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.'));
    }
}
