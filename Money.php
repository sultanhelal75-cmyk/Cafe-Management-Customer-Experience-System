<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    // Decimal strings -> integer hundredths. No floating point in order calculations.
    public static function minor(string|int $value): int
    {
        if (! preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/', (string) $value, $m)) {
            throw new InvalidArgumentException('Use a non-negative amount with at most two decimal places.');
        }

        return ((int) $m[1]) * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    public static function decimal(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function percent(int $amount, string $percent): int
    {
        return intdiv($amount * self::minor($percent) + 5000, 10000);
    }
}
