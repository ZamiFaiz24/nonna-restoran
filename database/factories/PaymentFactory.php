<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @var class-string<Payment>
     */
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'method' => $this->faker->randomElement(['cash', 'card', 'qris']),
            'amount' => 0,
            'status' => $this->faker->randomElement([
                ...array_fill(0, 8, 'paid'),
                'pending',
                'failed',
            ]),
            'reference' => 'PAY-'.strtoupper(Str::random(10)),
            'received_by' => User::query()
                ->whereIn('role', ['admin', 'kasir'])
                ->inRandomOrder()
                ->value('id'),
            'paid_at' => null,
            'created_at' => null,
            'updated_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Payment $payment): void {
            $order = $payment->order()->first();

            if ($order === null) {
                return;
            }

            if (! $payment->amount) {
                $payment->amount = (int) $order->total;
            }

            if (! $payment->created_at) {
                $payment->created_at = $order->created_at?->copy()->addMinutes(
                    $this->faker->numberBetween(5, 60)
                ) ?? now();
            }

            $payment->updated_at ??= $payment->created_at;

            if ($payment->status === 'paid' && ! $payment->paid_at) {
                $payment->paid_at = $payment->created_at;
            }
        });
    }
}
