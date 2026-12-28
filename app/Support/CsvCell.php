<?php

namespace App\Support;

class CsvCell
{
    public static function sanitize(mixed $value): string
    {
        $text = (string) ($value ?? '');
        if (preg_match('/^[\p{Z}\p{C}]*[=+@\-]|^[\x09\x0A\x0D]/u', $text) === 1) {
            $text = "'".$text;
        }

        // Excel's delimited text import can treat a line break inside a quoted cell as a new row.
        return preg_replace('/\R/u', ' ', $text) ?? $text;
    }
}
