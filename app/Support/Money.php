<?php

namespace App\Support;

class Money
{
    public static function idr(int|float|null $amount): string
    {
        $value = (int) round((float) ($amount ?? 0));

        return 'Rp ' . number_format($value, 0, ',', '.');
    }
}
