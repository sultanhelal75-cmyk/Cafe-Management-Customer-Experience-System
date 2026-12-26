<?php

namespace App\Support;

class Quantity
{
    // Inventory is measured to three decimal places in the item's own unit.
    public static function milli(string $quantity): int
    {
        [$whole,$fraction] = array_pad(explode('.', $quantity, 2), 2, '');

        return (int) $whole * 1000 + (int) str_pad($fraction, 3, '0');
    }

    public static function decimal(int $milli): string
    {
        return ($milli < 0 ? '-' : '').intdiv(abs($milli), 1000).'.'.str_pad((string) (abs($milli) % 1000), 3, '0', STR_PAD_LEFT);
    }
}
