<?php

namespace App\Services;

use App\Models\Order;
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
        $date = now()->toDateString();
        $today = now()->format('Ymd');
        $prefix = self::PREFIX.'-'.substr($today, 2);
        $prefixLength = strlen($prefix) + 1;

        return DB::transaction(function () use ($date, $prefix, $prefixLength): string {
            OrderCounter::query()->insertOrIgnore([
                'date' => $date,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = OrderCounter::query()
                ->where('date', $date)
                ->lockForUpdate()
                ->firstOrFail();

            $maxExisting = Order::query()
                ->where('number', 'like', $prefix.'-%')
                ->pluck('number')
                ->map(fn (string $number): int => (int) substr($number, $prefixLength))
                ->max() ?? 0;

            if ($counter->last_number < $maxExisting) {
                $counter->last_number = $maxExisting;
                $counter->save();
            }

            $counter->increment('last_number');

            return sprintf('%s-%03d', $prefix, $counter->fresh()->last_number);
        }, 3);
    }
}
