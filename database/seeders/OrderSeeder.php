<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OrderSeeder extends Seeder
{
    /**
     * @var array<int, int>
     */
    private array $activeSessionIds = [];

    public function run(): void
    {
        $menus = Menu::query()->get(['id', 'name', 'price']);

        if ($menus->isEmpty()) {
            $menus = Menu::factory()->count(10)->create();
        }

        $bookings = Booking::query()->get();

        if ($bookings->isEmpty()) {
            $bookings = Booking::factory()->count(10)->create();
        }

        $tableIds = RestaurantTable::query()->pluck('id');

        if ($tableIds->isEmpty()) {
            $tableIds = collect([RestaurantTable::factory()->create()->getKey()]);
        }

        $staffIds = User::query()
            ->whereIn('role', ['admin', 'kasir'])
            ->pluck('id')
            ->all();

        // Data lama hanya berisi pesanan selesai/dibatalkan. Variasi status
        // dikonsentrasikan pada minggu demo, Senin 7 Desember sampai 12 Desember.
        $start = Carbon::parse('2026-10-01')->startOfDay();
        $variationStart = Carbon::parse('2026-12-07')->startOfDay();
        $end = Carbon::parse('2026-12-12')->startOfDay();

        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $isDemoDay = $day->isSameDay($end);
            $ordersToday = $isDemoDay ? 15 : random_int(5, 12);
            $demoStatuses = $isDemoDay ? $this->demoDayStatuses() : [];

            $sequence = (int) Order::query()
                ->whereDate('created_at', $day->toDateString())
                ->pluck('number')
                ->map(fn (string $number): int => (int) substr($number, -3))
                ->max();

            for ($orderIndex = 0; $orderIndex < $ordersToday; $orderIndex++) {
                $status = $demoStatuses !== []
                    ? (string) array_shift($demoStatuses)
                    : $this->statusForDay($day, $variationStart);

                $isActive = in_array($status, ['pending', 'confirmed', 'preparing', 'ready'], true);

                $hour = $isDemoDay && $isActive
                    ? random_int(18, 21)
                    : ($isDemoDay ? random_int(11, 17) : random_int(11, 21));

                $createdAt = $day->copy()->setTime(
                    $hour,
                    random_int(0, 59),
                    random_int(0, 59),
                );

                $paymentStatus = $this->paymentStatusFor($status);

                $confirmedAt = in_array($status, ['confirmed', 'preparing', 'ready', 'completed'], true)
                    ? $createdAt->copy()->addMinutes(random_int(1, 20))
                    : null;

                $completedAt = $status === 'completed' && $confirmedAt !== null
                    ? $confirmedAt->copy()->addMinutes(random_int(15, 75))
                    : null;

                $cancelledAt = $status === 'cancelled'
                    ? $createdAt->copy()->addMinutes(random_int(5, 45))
                    : null;

                $isBooking = random_int(1, 100) <= 30;
                $booking = $isBooking ? $bookings->random() : null;

                $customerName = $booking?->name ?: fake()->name();
                $tableId = $booking?->table_id ?: $tableIds->random();
                $tableSessionId = $isDemoDay && $isActive && $paymentStatus === 'unpaid'
                    ? $this->activeSessionIdFor((int) $tableId, $createdAt)
                    : null;

                $sequence++;
                $number = sprintf('ORD-%s-%03d', $day->format('ymd'), $sequence);

                $order = Order::factory()->create([
                    'number' => $number,
                    'table_id' => $tableId,
                    'table_session_id' => $tableSessionId,
                    'customer_name' => $customerName,
                    'status' => $status,
                    'payment_status' => $paymentStatus,
                    'subtotal' => 0,
                    'tax' => 0,
                    'service' => 0,
                    'total' => 0,
                    'confirmed_by' => $confirmedAt !== null && $staffIds !== []
                        ? $staffIds[array_rand($staffIds)]
                        : null,
                    'confirmed_at' => $confirmedAt,
                    'completed_at' => $completedAt,
                    'cancelled_at' => $cancelledAt,
                    'cancel_reason' => $cancelledAt !== null
                        ? fake()->randomElement([
                            'Tamu membatalkan pesanan',
                            'Meja tidak tersedia',
                            'Perubahan rencana tamu',
                        ])
                        : null,
                    'created_at' => $createdAt,
                    'updated_at' => $completedAt ?? $cancelledAt ?? $confirmedAt ?? $createdAt,
                ]);

                $itemCount = random_int(2, 4);
                $subtotal = 0;

                for ($itemIndex = 0; $itemIndex < $itemCount; $itemIndex++) {
                    $menu = $menus->random();
                    $quantity = random_int(1, 3);
                    $lineSubtotal = (int) $menu->price * $quantity;
                    $subtotal += $lineSubtotal;
                    $itemCreatedAt = $createdAt->copy()->addMinutes(random_int(0, 5));

                    OrderItem::factory()->create([
                        'order_id' => $order->getKey(),
                        'menu_id' => $menu->getKey(),
                        'menu_name' => $menu->name,
                        'unit_price' => (int) $menu->price,
                        'quantity' => $quantity,
                        'subtotal' => $lineSubtotal,
                        'notes' => random_int(1, 100) <= 20 ? fake()->sentence(3) : null,
                        'status' => $this->itemStatusFor($status),
                        'created_at' => $itemCreatedAt,
                        'updated_at' => $itemCreatedAt,
                    ]);
                }

                $tax = (int) round($subtotal * 0.10);
                $service = (int) round($subtotal * 0.05);
                $total = $subtotal + $tax + $service;

                Order::query()->whereKey($order->getKey())->update([
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'service' => $service,
                    'total' => $total,
                ]);

                if ($paymentStatus === 'paid') {
                    $paidAt = $createdAt->copy()->addMinutes(random_int(5, 90));

                    Payment::factory()->create([
                        'order_id' => $order->getKey(),
                        'amount' => $total,
                        'status' => 'paid',
                        'received_by' => $staffIds !== [] ? $staffIds[array_rand($staffIds)] : null,
                        'paid_at' => $paidAt,
                        'created_at' => $paidAt,
                        'updated_at' => $paidAt,
                    ]);
                }
            }
        }
    }

    private function activeSessionIdFor(int $tableId, Carbon $openedAt): int
    {
        if (isset($this->activeSessionIds[$tableId])) {
            return $this->activeSessionIds[$tableId];
        }

        $session = TableSession::query()
            ->where('restaurant_table_id', $tableId)
            ->whereNull('closed_at')
            ->first();

        if ($session === null) {
            $session = TableSession::query()->create([
                'restaurant_table_id' => $tableId,
                'status' => 'open',
                'opened_at' => $openedAt,
            ]);

            RestaurantTable::query()
                ->whereKey($tableId)
                ->update(['status' => 'occupied']);
        }

        return $this->activeSessionIds[$tableId] = $session->id;
    }

    private function statusForDay(Carbon $day, Carbon $variationStart): string
    {
        if ($day->lt($variationStart)) {
            return random_int(1, 100) <= 5 ? 'cancelled' : 'completed';
        }

        return $this->randomVariationStatus();
    }

    private function randomVariationStatus(): string
    {
        return fake()->randomElement([
            ...array_fill(0, 10, 'pending'),
            ...array_fill(0, 10, 'confirmed'),
            ...array_fill(0, 10, 'preparing'),
            ...array_fill(0, 10, 'ready'),
            ...array_fill(0, 50, 'completed'),
            ...array_fill(0, 10, 'cancelled'),
        ]);
    }

    /**
     * @return list<string>
     */
    private function demoDayStatuses(): array
    {
        return collect([
            'pending', 'pending',
            'confirmed', 'confirmed',
            'preparing', 'preparing',
            'ready', 'ready',
            'completed', 'completed', 'completed', 'completed', 'completed',
            'cancelled', 'cancelled',
        ])->shuffle()->values()->all();
    }

    private function paymentStatusFor(string $status): string
    {
        return match ($status) {
            'completed' => 'paid',
            'pending', 'cancelled' => 'unpaid',
            'confirmed' => fake()->boolean(20) ? 'paid' : 'unpaid',
            'preparing' => fake()->boolean(30) ? 'paid' : 'unpaid',
            'ready' => fake()->boolean(60) ? 'paid' : 'unpaid',
            default => 'unpaid',
        };
    }

    private function itemStatusFor(string $orderStatus): string
    {
        return match ($orderStatus) {
            'pending', 'confirmed' => 'pending',
            'preparing' => fake()->boolean(70) ? 'ready' : 'pending',
            'ready', 'completed' => 'ready',
            'cancelled' => fake()->boolean(30) ? 'pending' : 'ready',
            default => 'pending',
        };
    }
}
