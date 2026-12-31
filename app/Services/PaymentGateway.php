<?php

namespace App\Services;

interface PaymentGateway
{
    /**
     * Buat transaksi QRIS di Midtrans.
     *
     * @return array{transaction_id: string, qr_url: string, payment_url: string|null}
     */
    public function createPayment(string $orderId, int $amount): array;

    /**
     * Ambil gambar QR dari action URL Midtrans dan kembalikan sebagai data URI PNG.
     */
    public function fetchQrImage(string $qrUrl): string;

    /**
     * Periksa status transaksi resmi Midtrans berdasarkan order ID.
     *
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
     *
     * `found = false` (misalnya status API 404) adalah observasi yang belum
     * membuktikan transaksi tidak pernah dibuat; pemanggil tidak boleh langsung
     * menandai Payment gagal hanya dari nilai ini.
     */
    public function getTransactionStatus(string $orderId): array;

    public function verifySignature(array $notification): bool;
}
