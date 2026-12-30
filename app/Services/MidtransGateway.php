<?php

namespace App\Services;

use App\Models\Order;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransGateway implements PaymentGateway
{
    private ?string $serverKey;

    public function __construct(?string $serverKey = null)
    {
        $this->serverKey = $serverKey;
    }

    public function createPayment(string $orderId, int $amount): array
    {
        $this->configureMidtrans();

        $order = $this->findOrder($orderId);
        $orderNumber = (string) ($order->number ?? $orderId);
        $customerName = (string) ($order->customer_name ?? $order->name ?? 'Pelanggan');
        $customerEmail = (string) ($order->customer_email ?? $order->email ?? '');

        $params = [
            'transaction_details' => [
                'order_id' => $orderNumber,
                'gross_amount' => $amount,
            ],
            'item_details' => [
                [
                    'id' => $orderNumber,
                    'name' => 'Pesanan ' . $orderNumber,
                    'quantity' => 1,
                    'price' => $amount,
                ],
            ],
            'customer_details' => [
                'first_name' => $customerName,
                'email' => $customerEmail,
            ],
            'payment_type' => 'qris',
        ];

        try {
            $response = Snap::createTransaction($params);
        } catch (\Throwable $e) {
            throw new \Exception($e->getMessage(), (int) $e->getCode(), $e);
        }

        $paymentUrl = $response->redirect_url ?? null;
        $transactionId = $response->transaction_id ?? $response->token ?? null;

        if (! is_string($paymentUrl) || $paymentUrl === '' || ! is_string($transactionId) || $transactionId === '') {
            throw new \Exception('Respons Midtrans tidak lengkap.');
        }

        return [
            'payment_url' => $paymentUrl,
            'qr_string' => isset($response->qr_string) && is_string($response->qr_string)
                ? $response->qr_string
                : null,
            'transaction_id' => $transactionId,
        ];
    }

    public function verifySignature(array $notification): bool
    {
        $requiredKeys = ['order_id', 'status_code', 'gross_amount', 'signature_key'];

        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $notification)) {
                return false;
            }

            $value = $notification[$key];

            if (! is_scalar($value) || (string) $value === '') {
                return false;
            }
        }

        $serverKey = $this->resolveServerKey();

        if ($serverKey === null || $serverKey === '') {
            return false;
        }

        $expectedSignature = hash(
            'sha256',
            (string) $notification['order_id']
            . (string) $notification['status_code']
            . (string) $notification['gross_amount']
            . $serverKey
        );

        return hash_equals($expectedSignature, (string) $notification['signature_key']);
    }

    private function configureMidtrans(): void
    {
        $serverKey = $this->resolveServerKey();

        if ($serverKey === null || $serverKey === '') {
            throw new \Exception('Server key Midtrans belum dikonfigurasi.');
        }

        Config::$serverKey = $serverKey;
        Config::$clientKey = (string) config('midtrans.client_key');
        Config::$isProduction = (bool) config('midtrans.is_production', false);
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    private function resolveServerKey(): ?string
    {
        if ($this->serverKey !== null) {
            return $this->serverKey;
        }

        $serverKey = config('midtrans.server_key');

        return is_string($serverKey) ? $serverKey : null;
    }

    private function findOrder(string $orderId): Order
    {
        $order = Order::query()->where('number', $orderId)->first();

        if ($order === null && ctype_digit($orderId)) {
            $order = Order::query()->find((int) $orderId);
        }

        if ($order === null) {
            throw new \Exception('Order tidak ditemukan: ' . $orderId);
        }

        return $order;
    }
}
