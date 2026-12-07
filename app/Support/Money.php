<?php

namespace App\Support;

class Money
{
    public const IGNORE_DIFFERENCE = 5.0;

    public static function round(float|int|string|null $value): float
    {
        return round((float) $value, 3);
    }

    public static function isMaterialDifference(float|int|string|null $a, float|int|string|null $b = 0): bool
    {
        return abs(self::round($a) - self::round($b)) >= self::IGNORE_DIFFERENCE;
    }

    public static function format(float|int|string|null $value): string
    {
        return number_format(self::round($value), 3, '.', ',');
    }

    public static function quantity(float|int|string|null $value): string
    {
        $n = self::round($value);

        return abs($n - round($n)) < 0.0005 ? number_format($n, 0) : self::format($n);
    }
}
