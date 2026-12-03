<?php

namespace App\Support;

class Rupiah
{
    public const PREFIX = 'Rp ';

    public static function format(int|float|string $amount): string
    {
        return self::PREFIX.number_format((float) $amount, 0, ',', '.');
    }
}
