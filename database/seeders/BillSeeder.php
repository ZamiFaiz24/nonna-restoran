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

            // Sisakan sebagian sesi tanpa tagihan agar "Minta Tagihan" bisa dicoba dari HP.
            if ($index % 4 > 1) {
                continue;
            }

            try {
                $bill = $bills->request($session);
            } catch (RuntimeException | ValidationException $exception) {
                $this->command?->warn(
                    "BillSeeder: meja {$session->restaurant_table_id} dilewati ({$exception->getMessage()})."
                );

                continue;
            }

            $latestOrderAt = $session->orders->max('created_at');
            $requestedAt = ($latestOrderAt?->copy() ?? $session->opened_at?->copy() ?? now())
                ->addMinutes(20);

            $bill->update(['requested_at' => $requestedAt, 'updated_at' => $requestedAt]);
            $created++;
        }

        $this->command?->info("BillSeeder: {$created} tagihan demo dibuat (status requested).");
    }

    /**
     * @return array<int, array{method: string, amount: int, tendered_amount?: int, reference?: string}>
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
                'reference' => 'DEMO-QRIS-'.$bill->id,
            ],
        ];
    }
}
