<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;

class Format
{
    public static function money(int|string|null $amount): string
    {
        return 'Rs. '.number_format((int) $amount);
    }

    public static function date(DateTimeInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        if ($date instanceof CarbonInterface || $date instanceof DateTimeInterface) {
            return $date->format('d-m-Y');
        }

        return date('d-m-Y', strtotime($date));
    }

    public static function cnic(?string $value): string
    {
        return $value ? Cnic::format($value) : '—';
    }
}
