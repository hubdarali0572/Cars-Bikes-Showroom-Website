<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    public static function toMinorUnits(string|int|float $amount): int
    {
        $amount = trim((string) $amount);
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Money must be a non-negative amount with up to two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    public static function fromMinorUnits(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absoluteAmount = abs($amount);
        $whole = intdiv($absoluteAmount, 100);
        $fraction = $absoluteAmount % 100;

        return $sign.$whole.'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
    }
}
