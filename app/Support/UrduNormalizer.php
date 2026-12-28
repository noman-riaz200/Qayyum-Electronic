<?php

namespace App\Support;

class UrduNormalizer
{
    /**
     * Fold common Urdu/Arabic letter variants so the same name still matches.
     */
    public static function normalize(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $value) ?? $value;

        $map = [
            'ي' => 'ی',
            'ى' => 'ی',
            'ئ' => 'ی',
            'ے' => 'ی',
            'ك' => 'ک',
            'ة' => 'ہ',
            'ۀ' => 'ہ',
            'ھ' => 'ہ',
            'ح' => 'ہ',
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ؤ' => 'و',
        ];

        $value = strtr($value, $map);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtolower($value);
    }

    public static function digits(?string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }
}
