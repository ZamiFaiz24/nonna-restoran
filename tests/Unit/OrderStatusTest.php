<?php

namespace Tests\Unit;

use App\Models\Order;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_transition_pending_to_confirmed(): void
    {
        $order = $this->makeOrder(['status' => 'pending']);

        $this->assertTrue($order->isPending());
        $this->assertFalse($order->isConfirmed());

        $order->status = 'confirmed';

        $this->assertTrue($order->isConfirmed());
        $this->assertFalse($order->isPending());
    }

    public function test_transition_confirmed_to_preparing(): void
    {
        $order = $this->makeOrder(['status' => 'confirmed']);

        $this->assertTrue($order->isConfirmed());
        $this->assertFalse($order->isPreparing());

        $order->status = 'preparing';

        $this->assertTrue($order->isPreparing());
        $this->assertFalse($order->isConfirmed());
    }

    public function test_transition_preparing_to_ready(): void
    {
        $order = $this->makeOrder(['status' => 'preparing']);

        $this->assertTrue($order->isPreparing());
        $this->assertFalse($order->isReady());

        $order->status = 'ready';

        $this->assertTrue($order->isReady());
        $this->assertFalse($order->isPreparing());
    }

    public function test_transition_ready_to_completed(): void
    {
        $order = $this->makeOrder([
            'status' => 'ready',
            'payment_status' => 'paid',
        ]);

        $this->assertTrue($order->isReady());
        $this->assertTrue($order->canBeCompleted());

        $order->status = 'completed';

        $this->assertSame('completed', $order->status);
        $this->assertFalse($order->isReady());
    }

    public function test_transition_invalid_pending_to_completed(): void
    {
        $order = $this->makeOrder([
            'status' => 'pending',
            'payment_status' => 'paid',
        ]);

        $this->assertTrue($order->isPending());
        $this->assertFalse($order->isReady());
        $this->assertFalse($order->canBeCompleted());
    }

    public function test_can_be_paid(): void
    {
        $order = $this->makeOrder([
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);

        $this->assertTrue($order->canBePaid());

        $order->payment_status = 'paid';

        $this->assertFalse($order->canBePaid());
    }

    public function test_ready_order_can_be_paid(): void
    {
        $order = $this->makeOrder([
            'status' => 'ready',
            'payment_status' => 'unpaid',
        ]);

        $this->assertTrue($order->canBePaid());
        $this->assertFalse($order->canBeCompleted());

        $order->payment_status = 'paid';

        $this->assertFalse($order->canBePaid());
        $this->assertTrue($order->canBeCompleted());
    }

    public function test_can_be_completed(): void
    {
        $order = $this->makeOrder([
            'status' => 'ready',
            'payment_status' => 'paid',
        ]);

        $this->assertTrue($order->canBeCompleted());

        $order->payment_status = 'unpaid';

        $this->assertFalse($order->canBeCompleted());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeOrder(array $attributes = []): Order
    {
        return new Order(array_merge([
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ], $attributes));
    }
}
