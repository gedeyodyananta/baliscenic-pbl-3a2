<?php

namespace App\Support;

class CsvCell
{
    public static function sanitize(mixed $value): string
    {
        $text = (string) ($value ?? '');
        if (preg_match('/^[\p{Z}\p{C}]*[=+@\-]|^[\x09\x0A\x0D]/u', $text) === 1) {
            return "'" . $text;
        }

        return $text;
    }
}
