<?php

namespace App\Support;

class Cnic
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return $digits === '' ? null : $digits;
    }

    public static function isValid(?string $value): bool
    {
        $normalized = self::normalize($value);

        return is_string($normalized) && preg_match('/^\d{13}$/', $normalized) === 1;
    }

    public static function format(?string $value): string
    {
        $normalized = self::normalize($value);
        if (! is_string($normalized) || strlen($normalized) !== 13) {
            return (string) $value;
        }

        return substr($normalized, 0, 5).'-'.substr($normalized, 5, 7).'-'.substr($normalized, 12, 1);
    }
}
