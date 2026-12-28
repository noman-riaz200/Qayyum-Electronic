<?php

namespace App\Support;

class Phone
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '92') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    public static function isValid(?string $value): bool
    {
        $normalized = self::normalize($value);

        return is_string($normalized) && preg_match('/^03\d{9}$/', $normalized) === 1;
    }

    public static function international(?string $value): ?string
    {
        $normalized = self::normalize($value);
        if (! is_string($normalized) || ! str_starts_with($normalized, '0')) {
            return $normalized;
        }

        return '92'.substr($normalized, 1);
    }

    public static function tel(?string $value): ?string
    {
        $international = self::international($value);

        return $international ? 'tel:+'.$international : null;
    }
}
