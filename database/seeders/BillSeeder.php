<?php

namespace Database\Seeders;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\TableSession;
use App\Models\User;
use App\Services\BillService;
use Illuminate\Database\Seeder;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BillSeeder extends Seeder
{
    public function run(): void
    {
        $bills = app(BillService::class);

        $sessions = TableSession::query()
            ->with(['orders', 'bill'])
            ->whereNull('closed_at')
            ->orderBy('id')
            ->get();

        if ($sessions->isEmpty()) {
            $this->command?->warn('BillSeeder: tidak ada sesi meja aktif. Jalankan OrderSeeder terlebih dahulu.');

            return;
        }

        $cashier = User::query()->where('role', 'kasir')->orderBy('id')->first()
            ?? User::query()->where('role', 'admin')->orderBy('id')->first();

        $created = 0;
        $paid = 0;

        foreach ($sessions as $index => $session) {
            if ($session->bill !== null) {
                continue;
            }

            $hasBillableOrders = $session->orders
                ->where('status', '!=', 'cancelled')
                ->where('payment_status', 'unpaid')
                ->isNotEmpty();

            if (! $hasBillableOrders) {
                continue;
            }

            $mode = $index % 4;

            // Sisakan sebagian sesi tanpa tagihan agar alur "Minta Tagihan"
            // tetap bisa dicoba dari halaman pelanggan.
            if (! in_array($mode, [0, 1], true)) {
                continue;
            }

            try {
                $bill = $bills->request($session);
            } catch (RuntimeException|ValidationException $exception) {
                $this->command?->warn(
                    "BillSeeder: meja {$session->restaurant_table_id} dilewati ({$exception->getMessage()})."
                );

                continue;
            }

            $latestOrderAt = $session->orders->max('created_at');
            $requestedAt = ($latestOrderAt?->copy() ?? $session->opened_at?->copy() ?? now())
                ->addMinutes(20);

            $bill->update(['requested_at' => $requestedAt]);
            $created++;

            if ($mode !== 1 || $cashier === null) {
                continue;
            }

            $payments = $this->demoPayments($bill, $paid === 0);

            try {
                $bills->pay($bill, $payments, $cashier);

                $paidAt = $requestedAt->copy()->addMinutes(25);

                Bill::query()->whereKey($bill->id)->update([
                    'paid_at' => $paidAt,
                    'updated_at' => $paidAt,
                ]);

                Payment::query()->where('bill_id', $bill->id)->update([
                    'paid_at' => $paidAt,
                    'created_at' => $paidAt,
                    'updated_at' => $paidAt,
                ]);

                $paid++;
            } catch (RuntimeException|ValidationException $exception) {
                $this->command?->warn(
                    "BillSeeder: pembayaran meja {$session->restaurant_table_id} dilewati ({$exception->getMessage()})."
                );
            }
        }

        $this->command?->info("BillSeeder: {$created} tagihan demo dibuat, {$paid} di antaranya lunas.");
    }

    /**
     * @return array<int, array{method: string, amount: int, tendered_amount?: int}>
     */
    private function demoPayments(Bill $bill, bool $split): array
    {
        if (! $split || $bill->total < 2) {
            return [[
                'method' => 'cash',
                'amount' => (int) $bill->total,
                'tendered_amount' => (int) $bill->total,
            ]];
        }

        $cash = (int) max(1, floor($bill->total / 2));
        $qris = (int) $bill->total - $cash;

        if ($qris < 1) {
            return [[
                'method' => 'cash',
                'amount' => (int) $bill->total,
                'tendered_amount' => (int) $bill->total,
            ]];
        }

        return [
            [
                'method' => 'cash',
                'amount' => $cash,
                'tendered_amount' => $cash + 5000,
            ],
            [
                'method' => 'qris',
                'amount' => $qris,
            ],
        ];
    }
}
