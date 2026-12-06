<?php

namespace App\Services;

use App\Models\OrderCounter;
use Illuminate\Support\Facades\DB;

class OrderNumberGenerator
{
    private const PREFIX = 'ORD';

    /**
     * Generate nomor pesanan unik untuk hari ini.
     *
     * @return string Contoh: "ORD-261205-001"
     */
    public static function generate(): string
    {
        $today = now()->format('Ymd');
        $prefix = self::PREFIX . '-' . substr($today, 2); // ORD-261205

        return DB::transaction(function () use ($today, $prefix) {
            $counter = OrderCounter::where('date', $today)->lockForUpdate()->first();

            if (! $counter) {
                $counter = OrderCounter::create([
                    'date' => $today,
                    'last_number' => 1,
                ]);
                $number = 1;
            } else {
                $counter->increment('last_number');
                $number = $counter->fresh()->last_number;
            }

            return sprintf('%s-%03d', $prefix, $number);
        }, 3); // retry maksimal 3x jika benturan
    }
}
