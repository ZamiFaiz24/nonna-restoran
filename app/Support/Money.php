<?php

namespace App\Support;

class Money
{
    /**
     * Format integer rupiah ke string Indonesia.
     *
     * @param  int  $value  Nilai dalam rupiah (contoh: 115000)
     * @return string       Contoh: "Rp 115.000"
     */
    public static function rupiah(int $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }

    /**
     * Parse string rupiah ke integer.
     *
     * @param  string  $value  Contoh: "Rp 115.000" atau "115.000"
     * @return int
     */
    public static function parse(string $value): int
    {
        $clean = preg_replace('/[^0-9]/', '', $value);
        return (int) $clean;
    }
}
