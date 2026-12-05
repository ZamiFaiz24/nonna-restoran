<?php

namespace App\Support;

use Illuminate\Support\Collection;

class DemoOrder
{
    /**
     * Build the demo order shown on cart, checkout, and status pages.
     *
     * @return array{
     *     table: string,
     *     code: string,
     *     items: Collection<int, array<string, mixed>>,
     *     subtotal: int,
     *     tax: int,
     *     service: int,
     *     total: int,
     *     item_count: int
     * }
     */
    public static function get(): array
    {
        $menu = collect(config('menu.items'))->keyBy('slug');

        $items = collect(config('demo-order.items'))
            ->map(function (array $line) use ($menu): array {
                $item = $menu->get($line['slug']);
                $qty = max(1, (int) $line['qty']);

                return [
                    ...$item,
                    'qty' => $qty,
                    'note' => $line['note'] ?? null,
                    'line_total' => $item['price'] * $qty,
                ];
            })
            ->values();

        $subtotal = $items->sum('line_total');
        $tax = (int) round($subtotal * 0.10);
        $service = (int) round($subtotal * 0.05);

        return [
            'table' => config('demo-order.table'),
            'code' => config('demo-order.code'),
            'items' => $items,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'service' => $service,
            'total' => $subtotal + $tax + $service,
            'item_count' => $items->sum('qty'),
        ];
    }
}
