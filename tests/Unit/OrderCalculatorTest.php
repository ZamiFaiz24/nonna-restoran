<?php

use App\Services\OrderCalculator;
use Tests\TestCase;

class OrderCalculatorTest extends TestCase
{
    public function test_subtotal_100000_hitung_pajak_service_dan_total(): void
    {
        $result = OrderCalculator::calculate([
            ['unit_price' => 100000, 'quantity' => 1],
        ]);

        $this->assertSame(100000, $result['subtotal']);
        $this->assertSame(10000, $result['tax']);
        $this->assertSame(5000, $result['service']);
        $this->assertSame(115000, $result['total']);
    }

    public function test_subtotal_nol_semua_nol(): void
    {
        $result = OrderCalculator::calculate([]);
        $this->assertSame(0, $result['subtotal']);
        $this->assertSame(0, $result['tax']);
        $this->assertSame(0, $result['service']);
        $this->assertSame(0, $result['total']);
    }

    public function test_subtotal_33333_pembulatan_benar(): void
    {
        $result = OrderCalculator::calculate([
            ['unit_price' => 33333, 'quantity' => 1],
        ]);

        $this->assertSame(33333, $result['subtotal']);
        $this->assertSame(3333, $result['tax']);   // round(33333 * 0.10) = 3333
        $this->assertSame(1667, $result['service']); // round(33333 * 0.05) = 1667
        $this->assertSame(38333, $result['total']);  // 33333 + 3333 + 1667
    }
}
