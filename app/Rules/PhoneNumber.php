<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

class PhoneNumber implements ValidationRule
{
    public const PATTERN = '\+?[0-9]{7,15}';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/\A'.self::PATTERN.'\z/', $value) || self::international($value) === null) {
            $fail('app.phone_invalid')->translate();
        }
    }

    public static function international(string $number): ?string
    {
        if (str_starts_with($number, '62')) {
            $number = '+'.$number;
        }

        $phones = PhoneNumberUtil::getInstance();
        try {
            $parsed = $phones->parse($number, 'ID');

            return $phones->isValidNumber($parsed)
                ? $phones->format($parsed, PhoneNumberFormat::E164)
                : null;
        } catch (NumberParseException) {
            return null;
        }
    }
}

