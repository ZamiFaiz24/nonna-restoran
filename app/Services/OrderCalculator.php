<?php

namespace App\Services;

use App\Models\Setting;

class OrderCalculator
{
    /**
     * Hitung total biaya pesanan.
     *
     * @param  array<int, array{unit_price: int, quantity: int}>  $items
     * @return array{subtotal: int, tax: int, service: int, total: int}
     */
    public static function calculate(array $items): array
    {
        $subtotal = array_reduce($items, fn(int $carry, array $item) => $carry + (($item['unit_price'] ?? 0) * (($item['quantity'] ?? 1))), 0);

        $taxRate = self::getTaxRate();
        $serviceRate = self::getServiceRate();

        $tax = (int) round($subtotal * $taxRate);
        $service = (int) round($subtotal * $serviceRate);
        $total = $subtotal + $tax + $service;

        return [
            'subtotal' => $subtotal,
            'tax' => $tax,
            'service' => $service,
            'total' => $total,
        ];
    }

    /**
     * Ambil tarif pajak dari settings (default 10% = 0.10).
     */
    public static function getTaxRate(): float
    {
        $rate = Setting::getValue('tax.rate', '10');
        return (float) $rate / 100;
    }

    /**
     * Ambil tarif service dari settings (default 5% = 0.05).
     */
    public static function getServiceRate(): float
    {
        $rate = Setting::getValue('service.rate', '5');
        return (float) $rate / 100;
    }
}
