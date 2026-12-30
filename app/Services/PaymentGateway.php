<?php

namespace App\Services;

interface PaymentGateway
{
    /**
     * @return array{payment_url: string, qr_string: string|null, transaction_id: string}
     */
    public function createPayment(string $orderId, int $amount): array;

    public function verifySignature(array $notification): bool;
}
