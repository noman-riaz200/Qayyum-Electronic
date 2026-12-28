<?php

namespace App\Support;

class EnglishNumber
{
    /**
     * @var array<int, string>
     */
    private const ONES = [
        0 => 'zero',
        1 => 'one',
        2 => 'two',
        3 => 'three',
        4 => 'four',
        5 => 'five',
        6 => 'six',
        7 => 'seven',
        8 => 'eight',
        9 => 'nine',
        10 => 'ten',
        11 => 'eleven',
        12 => 'twelve',
        13 => 'thirteen',
        14 => 'fourteen',
        15 => 'fifteen',
        16 => 'sixteen',
        17 => 'seventeen',
        18 => 'eighteen',
        19 => 'nineteen',
    ];

    /**
     * @var array<int, string>
     */
    private const TENS = [
        2 => 'twenty',
        3 => 'thirty',
        4 => 'forty',
        5 => 'fifty',
        6 => 'sixty',
        7 => 'seventy',
        8 => 'eighty',
        9 => 'ninety',
    ];

    public static function words(int $number): string
    {
        if ($number < 0) {
            return 'minus '.self::words(abs($number));
        }

        if ($number < 20) {
            return self::ONES[$number];
        }

        if ($number < 100) {
            $tens = intdiv($number, 10);
            $rest = $number % 10;

            return $rest > 0 ? self::TENS[$tens].' '.self::ONES[$rest] : self::TENS[$tens];
        }

        if ($number < 1000) {
            $hundreds = intdiv($number, 100);
            $rest = $number % 100;
            $text = self::ONES[$hundreds].' hundred';

            return $rest > 0 ? $text.' '.self::words($rest) : $text;
        }

        $parts = [];
        $scales = [
            10000000 => 'crore',
            100000 => 'lakh',
            1000 => 'thousand',
        ];

        foreach ($scales as $value => $label) {
            if ($number >= $value) {
                $count = intdiv($number, $value);
                $parts[] = self::words($count).' '.$label;
                $number %= $value;
            }
        }

        if ($number > 0) {
            $parts[] = self::words($number);
        }

        return implode(' ', $parts);
    }

    public static function rupees(int $number): string
    {
        return ucfirst(self::words($number)).' rupees';
    }
}
