<?php

namespace App\Support;

class Rupiah
{
    public static function toCents(int|float|string|null $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        if (is_int($amount)) {
            return $amount * 100;
        }

        if (is_string($amount)) {
            $trimmed = trim($amount);

            if (preg_match('/^([+-])?(\d+)(?:\.(\d{1,2}))?$/', $trimmed, $matches) === 1) {
                $sign = ($matches[1] ?? '') === '-' ? -1 : 1;
                $whole = (int) $matches[2];
                $fraction = (int) str_pad($matches[3] ?? '', 2, '0', STR_PAD_RIGHT);

                return $sign * (($whole * 100) + $fraction);
            }
        }

        $normalized = number_format(round((float) $amount, 2), 2, '.', '');

        return self::toCents($normalized);
    }

    public static function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absCents = abs($cents);
        $whole = intdiv($absCents, 100);
        $fraction = str_pad((string) ($absCents % 100), 2, '0', STR_PAD_LEFT);

        return "{$sign}{$whole}.{$fraction}";
    }

    public static function format(int|float|string|null $amount, bool $withPrefix = true): string
    {
        $cents = self::toCents($amount);
        $isNegative = $cents < 0;
        $absCents = abs($cents);

        $whole = intdiv($absCents, 100);
        $fraction = $absCents % 100;

        $formattedWhole = number_format($whole, 0, ',', '.');
        $formattedNumber = $fraction === 0
            ? $formattedWhole
            : $formattedWhole.','.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);

        if (! $withPrefix) {
            return ($isNegative ? '-' : '').$formattedNumber;
        }

        return ($isNegative ? '-Rp ' : 'Rp ').$formattedNumber;
    }
}
