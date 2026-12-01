<?php

namespace App\Support;

class Period
{
    public static function from(?string $value = null): string
    {
        return $value ?: now()->subMonthsNoOverflow(3)->startOfMonth()->toDateString();
    }

    public static function to(?string $value = null): string
    {
        return $value ?: now()->toDateString();
    }
}
