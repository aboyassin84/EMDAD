<?php

namespace App\Support;

class Money
{
    public static function round(float|int|string|null $value): float
    {
        return round((float) $value, 3);
    }

    public static function format(float|int|string|null $value): string
    {
        return number_format(self::round($value), 3, '.', ',');
    }
}
