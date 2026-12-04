<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class BaliTime
{
    public const TIMEZONE = 'Asia/Makassar';

    public static function today(): string
    {
        return CarbonImmutable::now(self::TIMEZONE)->toDateString();
    }
}
