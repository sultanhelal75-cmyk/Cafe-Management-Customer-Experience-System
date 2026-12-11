<?php

namespace App\Services;

use InvalidArgumentException;

/** Small byte-mode encoder: QR version 5, error correction L, mask 0, up to 106 bytes. */
class QrCode
{
    public function matrix(string $text): array
    {
        if (strlen($text) > 106) {
            throw new InvalidArgumentException('The menu URL must be at most 106 bytes. Use a shorter APP_URL.');
        }
        $bits = '0100'.str_pad(decbin(strlen($text)), 8, '0', STR_PAD_LEFT);
        foreach (unpack('C*', $text) ?: [] as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }
        $bits .= str_repeat('0', min(4, 864 - strlen($bits)));
        while (strlen($bits) % 8) {
            $bits .= '0';
        }
        $data = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $data[] = bindec(substr($bits, $i, 8));
        }
        $pad = 0;
        while (count($data) < 108) {
            $data[] = ($pad++ % 2 === 0 ? 236 : 17);
        }
        // Build the degree-26 Reed-Solomon generator over GF(256).
        $generator = [1];
        $root = 1;
        for ($i = 0; $i < 26; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            foreach ($generator as $j => $value) {
                $next[$j] ^= $value;
                $next[$j + 1] ^= $this->multiply($value, $root);
            }
            $generator = $next;
            $root = $this->multiply($root, 2);
        }
        $remainder = array_fill(0, 26, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            for ($j = 0; $j < 26; $j++) {
                $remainder[$j] ^= $this->multiply($generator[$j + 1], $factor);
            }
        }
        $stream = '';
        foreach (array_merge($data, $remainder) as $byte) {
            $stream .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }
        $size = 37;
        $m = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = $m;
        $set = function (int $x, int $y, bool $dark) use (&$m, &$reserved, $size) {
            if ($x >= 0 && $y >= 0 && $x < $size && $y < $size) {
                $m[$y][$x] = $dark;
                $reserved[$y][$x] = true;
            }
        };
        foreach ([[0, 0], [30, 0], [0, 30]] as [$left,$top]) {
            for ($dy = -1; $dy <= 7; $dy++) {
                for ($dx = -1; $dx <= 7; $dx++) {
                    $inside = $dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6;
                    $dark = $inside && ($dx === 0 || $dy === 0 || $dx === 6 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4));
                    $set($left + $dx, $top + $dy, $dark);
                }
            }
        }
        for ($i = 8; $i < $size - 8; $i++) {
            $set(6, $i, $i % 2 === 0);
            $set($i, 6, $i % 2 === 0);
        }
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $set(30 + $dx, 30 + $dy, max(abs($dx), abs($dy)) !== 1);
            }
        }
        // Two copies of format information: L = 01, mask = 000, BCH generator 0x537.
        $value = 8;
        $r = $value;
        for ($i = 0; $i < 10; $i++) {
            $r = ($r << 1) ^ (($r >> 9) * 0x537);
        }$format = (($value << 10) | $r) ^ 0x5412;
        $f = fn ($i) => (bool) (($format >> $i) & 1);
        for ($i = 0; $i <= 5; $i++) {
            $set(8, $i, $f($i));
        }$set(8, 7, $f(6));
        $set(8, 8, $f(7));
        $set(7, 8, $f(8));
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, $f($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $set($size - 1 - $i, 8, $f($i));
        }for ($i = 8; $i < 15; $i++) {
            $set(8, $size - 15 + $i, $f($i));
        }$set(8, $size - 8, true);
        $offset = 0;
        $up = true;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $y = $up ? $size - 1 - $step : $step;
                for ($column = 0; $column < 2; $column++) {
                    $x = $right - $column;
                    if ($reserved[$y][$x]) {
                        continue;
                    }
                    $bit = $offset < strlen($stream) && $stream[$offset] === '1';
                    $offset++;
                    $m[$y][$x] = $bit ^ (($x + $y) % 2 === 0);
                }
            }$up = ! $up;
        }

        return $m;
    }

    private function multiply(int $a, int $b): int
    {
        $answer = 0;
        while ($b) {
            if ($b & 1) {
                $answer ^= $a;
            }$a <<= 1;
            if ($a & 256) {
                $a ^= 0x11D;
            }$b >>= 1;
        }

        return $answer;
    }

    public function svg(string $url, string $brand): string
    {
        $m = $this->matrix($url);
        $label = htmlspecialchars($brand, ENT_QUOTES | ENT_XML1, 'UTF-8');
        // Four-module quiet zone; branding sits entirely outside the symbol.
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 450 525" role="img" aria-label="Menu QR code"><rect width="450" height="525" fill="white"/><g fill="#102d2c">';
        foreach ($m as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $svg .= '<rect x="'.(($x + 4) * 10).'" y="'.(($y + 4) * 10).'" width="10" height="10"/>';
                }
            }
        }

        return $svg.'</g><text x="225" y="478" text-anchor="middle" font-family="Georgia,serif" font-size="25" fill="#125f60">'.$label.'</text><text x="225" y="505" text-anchor="middle" font-family="sans-serif" font-size="14" fill="#125f60">Scan to explore our menu</text></svg>';
    }
}
