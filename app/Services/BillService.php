<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\PaymentMethod;
use App\Enums\TableSessionStatus;
use App\Exceptions\GatewayDefinitiveException;
use App\Exceptions\GatewayQrException;
use App\Exceptions\GatewayRecoveryException;
use App\Models\Bill;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class BillService
{
    private const CHARGE_LEASE_SECONDS = 120;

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

            $hasPendingGatewayPayment = $bill->payments()
                ->where('method', PaymentMethod::Gateway->value)
                ->where('status', 'pending')
                ->exists();

            if ($hasPendingGatewayPayment) {
                throw new RuntimeException('Masih ada transaksi pembayaran online yang menunggu penyelesaian.');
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

            $this->markBillAsPaid($bill);

            return $bill->fresh(['tableSession.table', 'orders', 'payments']);
        }, 3);
    }

    /**
     * Mulai atau pulihkan pembayaran online seluruh tagihan melalui gateway.
     *
     * @return array{payment: Payment, payment_url: string|null, qr_image: string, transaction_id: string}
     */
    public function startGatewayPayment(Bill $bill, PaymentGateway $gateway): array
    {
        $chargeLeaseToken = null;

        [$payment, $isNew] = DB::transaction(function () use ($bill, &$chargeLeaseToken): array {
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

            $pendingPayment = $bill->payments()
                ->where('method', PaymentMethod::Gateway->value)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($pendingPayment !== null) {
                return [$pendingPayment, false];
            }

            $chargeLeaseToken = (string) Str::uuid();

            $payment = Payment::query()->create([
                'order_id' => null,
                'bill_id' => $bill->id,
                'method' => PaymentMethod::Gateway->value,
                'amount' => (int) $bill->total,
                'tendered_amount' => null,
                'change_amount' => null,
                'status' => 'pending',
                'reference' => $this->generateGatewayReference($bill),
                'gateway_charge_token' => $chargeLeaseToken,
                'gateway_charge_lease_until' => now()->addSeconds(self::CHARGE_LEASE_SECONDS),
                'received_by' => null,
                'paid_at' => null,
            ]);

            return [$payment, true];
        }, 3);

        if (! $isNew) {
            return $this->resumePendingGatewayPayment($payment, $gateway);
        }

        $leaseToken = (string) $chargeLeaseToken;

        try {
            $charge = $gateway->createPayment((string) $payment->reference, (int) $payment->amount);
            $transactionId = $charge['transaction_id'] ?? null;
            $qrUrl = $charge['qr_url'] ?? null;

            if (! is_string($transactionId) || trim($transactionId) === '') {
                throw new GatewayRecoveryException(
                    'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.'
                );
            }

            $qrUrl = is_string($qrUrl) && trim($qrUrl) !== '' ? $qrUrl : null;
            $payment = $this->requirePendingGatewayPayment(
                $this->saveGatewayRecoveryData($payment, $transactionId, $qrUrl, $leaseToken),
                $payment
            );

            if ($qrUrl === null) {
                throw new GatewayRecoveryException(
                    'Transaksi pembayaran online sudah dibuat, tetapi QR belum dapat ditampilkan. Silakan coba lagi untuk memulihkan QR yang sama.'
                );
            }
        } catch (GatewayDefinitiveException $exception) {
            $this->markGatewayChargeDefinitivelyFailed($payment, $leaseToken);

            throw $exception;
        } catch (GatewayQrException $exception) {
            $payment = $this->requirePendingGatewayPayment(
                $this->saveGatewayRecoveryData($payment, $exception->transactionId, null, $leaseToken),
                $payment,
                $exception
            );

            throw new GatewayRecoveryException(
                'Transaksi pembayaran online sudah dibuat, tetapi QR belum dapat ditampilkan. Silakan coba lagi untuk memulihkan QR yang sama.',
                0,
                $exception
            );
        } catch (GatewayRecoveryException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new GatewayRecoveryException(
                'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.',
                0,
                $exception
            );
        } finally {
            $this->releaseGatewayChargeLease($payment, $leaseToken);
        }

        return $this->presentGatewayPayment($payment->fresh(), $gateway);
    }

    /**
     * Pulihkan QR/status untuk Payment gateway yang masih pending tanpa membuat charge baru.
     *
     * @return array{payment: Payment, payment_url: string|null, qr_image: string, transaction_id: string}
     */
    private function resumePendingGatewayPayment(Payment $payment, PaymentGateway $gateway): array
    {
        if ($this->hasActiveGatewayChargeLease($payment)) {
            throw new GatewayRecoveryException(
                'Pembayaran online sedang diproses. Silakan coba lagi beberapa saat lagi.'
            );
        }

        $qrUrl = is_string($payment->gateway_qr_url) && trim($payment->gateway_qr_url) !== ''
            ? $payment->gateway_qr_url
            : null;
        $presentException = null;

        if ($qrUrl !== null) {
            try {
                return $this->presentGatewayPayment($payment, $gateway);
            } catch (GatewayRecoveryException $exception) {
                $presentException = $exception;
            }
        }

        return $this->reconcilePendingGatewayPayment($payment, $gateway, $presentException);
    }

    /**
     * @return array{payment: Payment, payment_url: string|null, qr_image: string, transaction_id: string}
     */
    private function presentGatewayPayment(Payment $payment, PaymentGateway $gateway): array
    {
        $payment = $this->requirePendingGatewayPayment($payment->fresh(), $payment);
        $transactionId = $payment->gateway_transaction_id;
        $qrUrl = is_string($payment->gateway_qr_url) && trim($payment->gateway_qr_url) !== ''
            ? $payment->gateway_qr_url
            : null;

        if (! is_string($transactionId) || trim($transactionId) === '') {
            throw new GatewayRecoveryException(
                'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.'
            );
        }

        if ($qrUrl === null) {
            throw new GatewayRecoveryException(
                'Transaksi pembayaran online masih menunggu penyelesaian, tetapi QR belum tersedia. Silakan coba lagi beberapa saat lagi.'
            );
        }

        try {
            $qrImage = $gateway->fetchQrImage($qrUrl);
        } catch (\Throwable $exception) {
            throw new GatewayRecoveryException(
                'QR pembayaran belum dapat ditampilkan. Silakan coba lagi; transaksi yang sama akan digunakan.',
                0,
                $exception
            );
        }

        $payment = $this->requirePendingGatewayPayment($payment->fresh(), $payment);

        return [
            'payment' => $payment,
            'payment_url' => null,
            'qr_image' => $qrImage,
            'transaction_id' => $transactionId,
        ];
    }

    /**
     * Rekonsiliasi Payment pending melalui Get Status API Midtrans.
     *
     * @return array{payment: Payment, payment_url: string|null, qr_image: string, transaction_id: string}
     */
    private function reconcilePendingGatewayPayment(
        Payment $payment,
        PaymentGateway $gateway,
        ?\Throwable $presentException = null
    ): array {
        $existingQrUrl = is_string($payment->gateway_qr_url) && trim($payment->gateway_qr_url) !== ''
            ? $payment->gateway_qr_url
            : null;
        $status = $this->fetchVerifiedGatewayStatus($payment, $gateway);

        if (! $status['found']) {
            throw new GatewayRecoveryException(
                'Status transaksi pembayaran online belum ditemukan di Midtrans dan belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.',
                0,
                $presentException
            );
        }

        $payment = $this->requirePendingGatewayPayment(
            $this->saveGatewayRecoveryData(
                $payment,
                $status['transaction_id'] ?? $payment->gateway_transaction_id,
                $status['qr_url'] ?? $existingQrUrl
            ),
            $payment,
            $presentException
        );

        $payment = $this->applyGatewayNotification($payment, [
            'order_id' => (string) $payment->reference,
            'status_code' => $status['status_code'] ?? '',
            'gross_amount' => $status['gross_amount'] ?? '',
            'transaction_status' => $status['transaction_status'] ?? '',
            'fraud_status' => $status['fraud_status'] ?? null,
        ]);

        if ($payment->status === 'paid') {
            throw new RuntimeException('Tagihan ini sudah dibayar.');
        }

        if ($payment->status === 'failed') {
            throw new RuntimeException(
                'Transaksi pembayaran online sebelumnya gagal atau kedaluwarsa. Silakan coba lagi.'
            );
        }

        if ($payment->status !== 'pending') {
            throw new GatewayRecoveryException(
                'Status pembayaran online belum dapat diproses. Silakan coba lagi beberapa saat lagi.',
                0,
                $presentException
            );
        }

        $recoveredQrUrl = is_string($payment->gateway_qr_url) && trim($payment->gateway_qr_url) !== ''
            ? $payment->gateway_qr_url
            : null;

        if ($recoveredQrUrl !== null && $recoveredQrUrl !== $existingQrUrl) {
            try {
                return $this->presentGatewayPayment($payment, $gateway);
            } catch (GatewayRecoveryException $exception) {
                $presentException = $exception;
            }
        }

        if ($recoveredQrUrl === null) {
            throw new GatewayRecoveryException(
                'Transaksi pembayaran online masih menunggu penyelesaian, tetapi QR belum tersedia. Silakan coba lagi beberapa saat lagi.',
                0,
                $presentException
            );
        }

        throw new GatewayRecoveryException(
            'QR pembayaran belum dapat ditampilkan. Silakan coba lagi; transaksi yang sama akan digunakan.',
            0,
            $presentException
        );
    }

    /**
     * @return array{
     *     found: bool,
     *     order_id: string|null,
     *     transaction_id: string|null,
     *     transaction_status: string|null,
     *     status_code: string|null,
     *     gross_amount: string|null,
     *     fraud_status: string|null,
     *     qr_url: string|null
     * }
     */
    private function fetchVerifiedGatewayStatus(Payment $payment, PaymentGateway $gateway): array
    {
        try {
            $status = $gateway->getTransactionStatus((string) $payment->reference);
        } catch (\Throwable $exception) {
            throw new GatewayRecoveryException(
                'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.',
                0,
                $exception
            );
        }

        if (! is_bool($status['found'] ?? null)) {
            throw new GatewayRecoveryException(
                'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.'
            );
        }

        if (! $status['found']) {
            return $status;
        }

        $transactionStatus = $status['transaction_status'] ?? null;

        if (! is_string($transactionStatus) || trim($transactionStatus) === '') {
            throw new GatewayRecoveryException(
                'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.'
            );
        }

        $orderId = $status['order_id'] ?? null;

        if (is_string($orderId) && trim($orderId) !== '' && $orderId !== (string) $payment->reference) {
            throw new GatewayRecoveryException(
                'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.'
            );
        }

        if (! $this->gatewayAmountMatches($payment, $status['gross_amount'] ?? null)) {
            throw new GatewayRecoveryException(
                'Status transaksi Midtrans tidak sesuai dengan pembayaran. Silakan coba lagi beberapa saat lagi.'
            );
        }

        $transactionId = $status['transaction_id'] ?? null;
        $storedTransactionId = $payment->gateway_transaction_id;

        if (
            is_string($transactionId)
            && trim($transactionId) !== ''
            && is_string($storedTransactionId)
            && trim($storedTransactionId) !== ''
            && $transactionId !== $storedTransactionId
        ) {
            throw new GatewayRecoveryException(
                'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.'
            );
        }

        return $status;
    }

    private function hasActiveGatewayChargeLease(Payment $payment): bool
    {
        return is_string($payment->gateway_charge_token)
            && trim($payment->gateway_charge_token) !== ''
            && $payment->gateway_charge_lease_until !== null
            && $payment->gateway_charge_lease_until->isFuture();
    }

    private function releaseGatewayChargeLease(Payment $payment, ?string $leaseToken): void
    {
        if (! is_string($leaseToken) || trim($leaseToken) === '') {
            return;
        }

        Payment::query()
            ->whereKey($payment->id)
            ->where('gateway_charge_token', $leaseToken)
            ->update([
                'gateway_charge_token' => null,
                'gateway_charge_lease_until' => null,
            ]);
    }

    private function markGatewayChargeDefinitivelyFailed(Payment $payment, string $leaseToken): void
    {
        $updated = Payment::query()
            ->whereKey($payment->id)
            ->where('status', 'pending')
            ->where('gateway_charge_token', $leaseToken)
            ->update([
                'status' => 'failed',
                'gateway_charge_token' => null,
                'gateway_charge_lease_until' => null,
            ]);

        if ($updated > 0) {
            return;
        }

        $current = $payment->fresh();

        if ($current !== null && $current->status === 'paid') {
            throw new RuntimeException('Tagihan ini sudah dibayar.');
        }

        if ($current !== null && $current->status === 'failed') {
            return;
        }

        throw new GatewayRecoveryException(
            'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.'
        );
    }

    private function requirePendingGatewayPayment(
        ?Payment $payment,
        Payment $original,
        ?\Throwable $previous = null
    ): Payment {
        if ($payment !== null && $payment->status === 'pending') {
            return $payment;
        }

        $current = $payment ?? $original->fresh();

        if ($current !== null && $current->status === 'paid') {
            throw new RuntimeException('Tagihan ini sudah dibayar.');
        }

        if ($current !== null && $current->status === 'failed') {
            throw new RuntimeException(
                'Transaksi pembayaran online sebelumnya gagal atau kedaluwarsa. Silakan coba lagi.'
            );
        }

        throw new GatewayRecoveryException(
            'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.',
            0,
            $previous
        );
    }

    private function saveGatewayRecoveryData(
        Payment $payment,
        ?string $transactionId,
        ?string $qrUrl,
        ?string $leaseToken = null
    ): ?Payment {
        $query = Payment::query()
            ->whereKey($payment->id)
            ->where('status', 'pending');

        if ($leaseToken !== null) {
            $query->where('gateway_charge_token', $leaseToken);
        }

        $updated = $query->update([
            'gateway_transaction_id' => is_string($transactionId) && trim($transactionId) !== '' ? $transactionId : null,
            'gateway_qr_url' => is_string($qrUrl) && trim($qrUrl) !== '' ? $qrUrl : null,
            'gateway_charge_token' => null,
            'gateway_charge_lease_until' => null,
        ]);

        return $updated > 0 ? Payment::query()->find($payment->id) : null;
    }

    /**
     * Terapkan notifikasi gateway yang sudah lolos verifikasi signature.
     */
    public function applyGatewayNotification(Payment $payment, array $notification): Payment
    {
        return DB::transaction(function () use ($payment, $notification): Payment {
            $payment = Payment::query()->findOrFail($payment->id);

            if ($payment->bill_id === null || $payment->method !== PaymentMethod::Gateway->value) {
                throw new InvalidArgumentException('Pembayaran gateway tidak valid.');
            }

            $bill = Bill::query()
                ->lockForUpdate()
                ->findOrFail($payment->bill_id);

            $payment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $reference = (string) ($notification['order_id'] ?? '');

            if ($reference === '' || $payment->reference !== $reference) {
                throw new InvalidArgumentException('Referensi pembayaran tidak sesuai.');
            }

            if (! $this->gatewayAmountMatches($payment, $notification['gross_amount'] ?? null)) {
                throw new InvalidArgumentException('Nominal notifikasi tidak sesuai dengan pembayaran.');
            }

            $transactionStatus = (string) ($notification['transaction_status'] ?? '');

            if ($this->isSuccessfulGatewayTransaction($notification)) {
                if ($payment->status === 'paid') {
                    return $payment;
                }

                if (! in_array($payment->status, ['pending', 'failed'], true)) {
                    return $payment;
                }

                $billAlreadyPaid = $bill->isPaid();
                $shouldMarkBillPaid = ! $billAlreadyPaid && $bill->isRequested();
                $attributes = [
                    'status' => 'paid',
                    'paid_at' => now(),
                    'gateway_charge_token' => null,
                    'gateway_charge_lease_until' => null,
                ];

                if (! $shouldMarkBillPaid) {
                    $attributes['overpayment_detected_at'] = now();
                }

                $payment->update($attributes);

                if ($shouldMarkBillPaid) {
                    $this->markBillAsPaid($bill);
                }

                return $payment->fresh();
            }

            if (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
                if ($payment->status === 'pending') {
                    $payment->update([
                        'status' => 'failed',
                        'gateway_charge_token' => null,
                        'gateway_charge_lease_until' => null,
                    ]);
                }

                return $payment->fresh();
            }

            if (in_array($transactionStatus, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
                if ($payment->status === 'paid') {
                    $payment->update(['status' => 'refunded']);
                }

                return $payment->fresh();
            }

            return $payment;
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

    private function markBillAsPaid(Bill $bill): void
    {
        $bill->orders()->update(['payment_status' => 'paid']);

        $bill->update([
            'status' => BillStatus::Paid->value,
            'paid_at' => now(),
        ]);
    }

    private function generateGatewayReference(Bill $bill): string
    {
        return sprintf('BILL-%d-%s', $bill->id, Str::upper(Str::random(12)));
    }

    private function isSuccessfulGatewayTransaction(array $notification): bool
    {
        if ((string) ($notification['status_code'] ?? '') !== '200') {
            return false;
        }

        $transactionStatus = (string) ($notification['transaction_status'] ?? '');

        if ($transactionStatus === 'settlement') {
            return true;
        }

        if ($transactionStatus !== 'capture') {
            return false;
        }

        $fraudStatus = $notification['fraud_status'] ?? null;

        return $fraudStatus === null || $fraudStatus === '' || $fraudStatus === 'accept';
    }

    private function gatewayAmountMatches(Payment $payment, mixed $grossAmount): bool
    {
        if (! is_scalar($grossAmount) || ! is_numeric((string) $grossAmount)) {
            return false;
        }

        $expectedCents = (int) $payment->amount * 100;
        $actualCents = (int) round((float) $grossAmount * 100);

        return $actualCents === $expectedCents;
    }
}
