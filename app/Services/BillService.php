<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\TableSessionStatus;
use App\Models\Bill;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BillService
{
    /**
     * Buat tagihan meja dari semua order sesi yang belum dibayar.
     */
    public function request(TableSession $session): Bill
    {
        return DB::transaction(function () use ($session): Bill {
            $session = TableSession::query()
                ->lockForUpdate()
                ->findOrFail($session->id);

            if (! $session->isOpen()) {
                throw new RuntimeException('Sesi meja sudah ditutup.');
            }

            $hasUnreadyOrders = Order::query()
                ->where('table_session_id', $session->id)
                ->whereNotIn('status', ['ready', 'completed', 'cancelled'])
                ->exists();

            if ($hasUnreadyOrders) {
                throw new RuntimeException('Masih ada pesanan yang belum siap. Tunggu dapur menyelesaikan semua pesanan sebelum meminta tagihan.');
            }

            $existing = Bill::query()
                ->where('table_session_id', $session->id)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $orders = Order::query()
                ->where('table_session_id', $session->id)
                ->where('status', '!=', 'cancelled')
                ->where('payment_status', 'unpaid')
                ->orderBy('id')
                ->get();

            if ($orders->isEmpty()) {
                throw new RuntimeException('Tidak ada pesanan yang bisa ditagihkan.');
            }

            $subtotal = (int) $orders->sum('subtotal');
            $taxRate = OrderCalculator::getTaxRate();
            $serviceRate = OrderCalculator::getServiceRate();
            $tax = (int) round($subtotal * $taxRate);
            $service = (int) round($subtotal * $serviceRate);
            $total = $subtotal + $tax + $service;

            $bill = Bill::query()->create([
                'table_session_id' => $session->id,
                'access_token' => (string) Str::uuid(),
                'status' => BillStatus::Requested->value,
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'service_rate' => $serviceRate,
                'tax' => $tax,
                'service' => $service,
                'total' => $total,
                'requested_at' => now(),
            ]);

            $bill->orders()->attach(
                $orders->mapWithKeys(fn (Order $order): array => [
                    $order->id => ['subtotal' => (int) $order->subtotal],
                ])->all()
            );

            return $bill->fresh(['tableSession.table', 'orders']);
        }, 3);
    }

    /**
     * Catat pembayaran level meja. Satu baris payment per metode.
     *
     * @param  array<int, array{method: string, amount: int|string, tendered_amount?: int|string|null, reference?: string|null}>  $payments
     */
    public function pay(Bill $bill, array $payments, User $cashier): Bill
    {
        return DB::transaction(function () use ($bill, $payments, $cashier): Bill {
            $bill = Bill::query()
                ->lockForUpdate()
                ->findOrFail($bill->id);

            if (! $bill->isRequested()) {
                throw new RuntimeException('Tagihan ini tidak dapat dibayar.');
            }

            $hasUnreadyOrders = $bill->orders()
                ->whereNotIn('orders.status', ['ready', 'completed', 'cancelled'])
                ->exists();

            if ($hasUnreadyOrders) {
                throw new RuntimeException('Masih ada pesanan yang belum siap. Tunggu dapur menyelesaikan semua pesanan di tagihan ini.');
            }

            $normalized = collect($payments)->map(function (array $payment): array {
                $method = (string) ($payment['method'] ?? '');
                $amount = (int) ($payment['amount'] ?? 0);
                $tendered = $payment['tendered_amount'] ?? null;
                $tendered = $tendered === null || $tendered === '' ? null : (int) $tendered;
                $reference = is_scalar($payment['reference'] ?? null)
                    ? trim((string) $payment['reference'])
                    : null;
                $reference = $reference === '' ? null : $reference;

                if (! in_array($method, ['cash', 'card', 'qris'], true)) {
                    throw ValidationException::withMessages([
                        'payments' => 'Metode pembayaran tidak valid.',
                    ]);
                }

                if ($amount < 1) {
                    throw ValidationException::withMessages([
                        'payments' => 'Nominal pembayaran harus lebih dari nol.',
                    ]);
                }

                if ($method === 'cash') {
                    $reference = null;
                    $tendered ??= $amount;

                    if ($tendered < $amount) {
                        throw ValidationException::withMessages([
                            'payments' => 'Uang tunai yang diterima tidak boleh kurang dari nominal pembayaran.',
                        ]);
                    }

                    $change = $tendered - $amount;
                } else {
                    if ($reference === null) {
                        throw ValidationException::withMessages([
                            'payments' => 'Referensi pembayaran wajib diisi untuk metode kartu atau QRIS.',
                        ]);
                    }

                    $tendered = null;
                    $change = null;
                }

                return [
                    'method' => $method,
                    'amount' => $amount,
                    'tendered_amount' => $tendered,
                    'change_amount' => $change,
                    'reference' => $reference,
                ];
            });

            if ((int) $normalized->sum('amount') !== (int) $bill->total) {
                throw ValidationException::withMessages([
                    'payments' => 'Total pembayaran harus sama dengan total tagihan.',
                ]);
            }

            foreach ($normalized as $payment) {
                Payment::query()->create([
                    'order_id' => null,
                    'bill_id' => $bill->id,
                    'method' => $payment['method'],
                    'amount' => $payment['amount'],
                    'tendered_amount' => $payment['tendered_amount'],
                    'change_amount' => $payment['change_amount'],
                    'reference' => $payment['reference'],
                    'status' => 'paid',
                    'received_by' => $cashier->id,
                    'paid_at' => now(),
                ]);
            }

            $bill->orders()->update(['payment_status' => 'paid']);

            $bill->update([
                'status' => BillStatus::Paid->value,
                'paid_at' => now(),
            ]);

            return $bill->fresh(['tableSession.table', 'orders', 'payments']);
        }, 3);
    }

    /**
     * Tutup sesi meja setelah tagihan lunas dan semua order siap.
     */
    public function close(Bill $bill, User $cashier): TableSession
    {
        return DB::transaction(function () use ($bill, $cashier): TableSession {
            $bill = Bill::query()
                ->lockForUpdate()
                ->findOrFail($bill->id);

            if (! $bill->isPaid()) {
                throw new RuntimeException('Tagihan belum lunas.');
            }

            $session = TableSession::query()->findOrFail($bill->table_session_id);
            $table = RestaurantTable::query()
                ->lockForUpdate()
                ->findOrFail($session->restaurant_table_id);

            $session = TableSession::query()
                ->lockForUpdate()
                ->findOrFail($bill->table_session_id);

            if ($session->isClosed()) {
                return $session;
            }

            $hasUnreadyOrders = Order::query()
                ->where('table_session_id', $session->id)
                ->whereNotIn('status', ['ready', 'completed', 'cancelled'])
                ->exists();

            if ($hasUnreadyOrders) {
                throw new RuntimeException('Masih ada pesanan yang sedang diproses dapur.');
            }

            Order::query()
                ->where('table_session_id', $session->id)
                ->where('status', 'ready')
                ->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

            $session->update([
                'status' => TableSessionStatus::Closed->value,
                'closed_at' => now(),
                'closed_by' => $cashier->id,
            ]);

            $table->update(['status' => 'available']);

            return $session->fresh();
        }, 3);
    }
}
