<?php

namespace App\Services;

use App\Exceptions\GatewayAmbiguousException;
use App\Exceptions\GatewayDefinitiveException;
use App\Exceptions\GatewayQrException;
use Closure;
use Illuminate\Support\Facades\Http;
use Midtrans\Config;
use Midtrans\CoreApi;
use Midtrans\Transaction;

class MidtransGateway implements PaymentGateway
{
    private ?string $serverKey;

    /**
     * @var Closure(array<string, mixed>): mixed
     */
    private Closure $charge;

    /**
     * @var Closure(string, string): array{status: int, content_type: string|null, body: string}
     */
    private Closure $fetchQr;

    /**
     * @var Closure(string): mixed
     */
    private Closure $status;

    public function __construct(
        ?string $serverKey = null,
        ?callable $charge = null,
        ?callable $fetchQr = null,
        ?callable $status = null
    ) {
        $this->serverKey = $serverKey;
        $this->charge = $charge !== null
            ? Closure::fromCallable($charge)
            : static fn (array $params): mixed => CoreApi::charge($params);
        $this->fetchQr = $fetchQr !== null
            ? Closure::fromCallable($fetchQr)
            : fn (string $url, string $serverKey): array => $this->requestQrImage($url, $serverKey);
        $this->status = $status !== null
            ? Closure::fromCallable($status)
            : static fn (string $orderId): mixed => Transaction::status($orderId);
    }

    public function createPayment(string $orderId, int $amount): array
    {
        $params = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'item_details' => [
                [
                    'id' => $orderId,
                    'name' => 'Tagihan '.$orderId,
                    'quantity' => 1,
                    'price' => $amount,
                ],
            ],
        ];

        try {
            $response = $this->withMidtransConfig(
                fn (): mixed => ($this->charge)($params),
                $this->chargeIdempotencyKey($orderId),
                true
            );
        } catch (GatewayDefinitiveException|GatewayAmbiguousException|GatewayQrException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if ($this->isDefinitiveFailureCode((int) $e->getCode())) {
                throw new GatewayDefinitiveException('Midtrans menolak pembuatan transaksi QRIS.', (int) $e->getCode(), $e);
            }

            throw new GatewayAmbiguousException('Status pembuatan transaksi QRIS belum dapat dipastikan.', (int) $e->getCode(), $e);
        }

        $data = is_array($response) ? $response : (array) $response;
        $transactionId = $data['transaction_id'] ?? null;

        if (! is_string($transactionId) || trim($transactionId) === '') {
            $statusCode = isset($data['status_code']) && is_numeric((string) $data['status_code'])
                ? (int) $data['status_code']
                : null;

            if ($statusCode !== null && $this->isDefinitiveFailureCode($statusCode)) {
                throw new GatewayDefinitiveException('Midtrans menolak pembuatan transaksi QRIS.');
            }

            throw new GatewayAmbiguousException('Respons Midtrans tidak memiliki transaction_id yang valid.');
        }

        $action = $this->findQrAction($data['actions'] ?? null);

        if ($action === null) {
            throw new GatewayQrException(
                'Respons Midtrans tidak memiliki action QR yang valid.',
                $transactionId
            );
        }

        if (strtoupper((string) ($action['method'] ?? '')) !== 'GET') {
            throw new GatewayQrException(
                'Action QR Midtrans tidak menggunakan metode GET.',
                $transactionId
            );
        }

        $actionUrl = $action['url'] ?? null;

        if (! is_string($actionUrl)) {
            throw new GatewayQrException(
                'Action QR Midtrans tidak memiliki URL yang valid.',
                $transactionId
            );
        }

        try {
            $qrUrl = $this->validateQrUrl($actionUrl);
        } catch (GatewayQrException $e) {
            throw new GatewayQrException($e->getMessage(), $transactionId, $e);
        }

        return [
            'transaction_id' => $transactionId,
            'qr_url' => $qrUrl,
            'payment_url' => null,
        ];
    }

    public function fetchQrImage(string $qrUrl): string
    {
        $qrUrl = $this->validateQrUrl($qrUrl);
        $serverKey = $this->resolveServerKey();

        if ($serverKey === null || $serverKey === '') {
            throw new GatewayQrException('Server key Midtrans belum dikonfigurasi.');
        }

        try {
            $response = ($this->fetchQr)($qrUrl, $serverKey);
        } catch (\Throwable $e) {
            throw new GatewayQrException('Gagal mengambil gambar QR dari Midtrans.', null, $e);
        }

        $data = is_array($response) ? $response : [];
        $status = $data['status'] ?? null;
        $contentType = $data['content_type'] ?? null;
        $body = $data['body'] ?? null;

        if (! is_int($status) || $status !== 200) {
            throw new GatewayQrException('Midtrans mengembalikan status gambar QR yang tidak valid.');
        }

        $mimeType = is_string($contentType)
            ? strtolower(trim(explode(';', $contentType)[0]))
            : null;

        if ($mimeType !== 'image/png') {
            throw new GatewayQrException('Respons gambar QR Midtrans bukan PNG.');
        }

        if (
            ! is_string($body)
            || $body === ''
            || strlen($body) > 2 * 1024 * 1024
            || ! str_starts_with($body, "\x89PNG\r\n\x1a\n")
        ) {
            throw new GatewayQrException('Isi gambar QR Midtrans tidak valid.');
        }

        return 'data:image/png;base64,'.base64_encode($body);
    }

    public function getTransactionStatus(string $orderId): array
    {
        try {
            $response = $this->withMidtransConfig(
                fn (): mixed => ($this->status)($orderId)
            );
        } catch (GatewayDefinitiveException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if ((int) $e->getCode() === 404) {
                return $this->emptyTransactionStatus();
            }

            throw new GatewayAmbiguousException('Status transaksi Midtrans belum dapat diperiksa.', (int) $e->getCode(), $e);
        }

        $data = is_array($response) ? $response : (array) $response;
        $statusCode = $this->scalarString($data['status_code'] ?? null);

        if ($statusCode === '404') {
            return $this->emptyTransactionStatus();
        }

        $transactionStatus = $this->scalarString($data['transaction_status'] ?? null);

        if ($transactionStatus === null) {
            throw new GatewayAmbiguousException('Respons status Midtrans tidak memiliki transaction_status yang valid.');
        }

        $qrUrl = null;
        $action = $this->findQrAction($data['actions'] ?? null);

        if (
            $action !== null
            && strtoupper((string) ($action['method'] ?? '')) === 'GET'
            && is_string($action['url'] ?? null)
        ) {
            try {
                $qrUrl = $this->validateQrUrl($action['url']);
            } catch (GatewayQrException) {
                $qrUrl = null;
            }
        }

        return [
            'found' => true,
            'order_id' => $this->scalarString($data['order_id'] ?? null),
            'transaction_id' => $this->scalarString($data['transaction_id'] ?? null),
            'transaction_status' => strtolower($transactionStatus),
            'status_code' => $statusCode,
            'gross_amount' => $this->scalarString($data['gross_amount'] ?? null),
            'fraud_status' => $this->scalarString($data['fraud_status'] ?? null),
            'qr_url' => $qrUrl,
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
            'sha512',
            (string) $notification['order_id']
            .(string) $notification['status_code']
            .(string) $notification['gross_amount']
            .$serverKey
        );

        return hash_equals($expectedSignature, (string) $notification['signature_key']);
    }

    /**
     * @return array{
     *     found: false,
     *     order_id: null,
     *     transaction_id: null,
     *     transaction_status: null,
     *     status_code: null,
     *     gross_amount: null,
     *     fraud_status: null,
     *     qr_url: null
     * }
     */
    private function emptyTransactionStatus(): array
    {
        return [
            'found' => false,
            'order_id' => null,
            'transaction_id' => null,
            'transaction_status' => null,
            'status_code' => null,
            'gross_amount' => null,
            'fraud_status' => null,
            'qr_url' => null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findQrAction(mixed $actions): ?array
    {
        if (! is_array($actions)) {
            return null;
        }

        $candidates = [];

        foreach ($actions as $action) {
            $actionData = is_array($action)
                ? $action
                : (is_object($action) ? (array) $action : null);

            if ($actionData === null) {
                continue;
            }

            $name = $actionData['name'] ?? null;

            if (in_array($name, ['generate-qr-code', 'generate-qr-code-v2'], true)) {
                $candidates[$name] = $actionData;
            }
        }

        foreach (['generate-qr-code-v2', 'generate-qr-code'] as $name) {
            if (isset($candidates[$name])) {
                return $candidates[$name];
            }
        }

        return null;
    }

    private function validateQrUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '' || preg_match('/\s/', $url) === 1) {
            throw new GatewayQrException('URL action QR Midtrans tidak valid.');
        }

        $parts = parse_url($url);
        $expectedHost = (bool) config('midtrans.is_production', false)
            ? 'api.midtrans.com'
            : 'api.sandbox.midtrans.com';

        if (
            $parts === false
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || strtolower((string) ($parts['host'] ?? '')) !== $expectedHost
            || ! isset($parts['path'])
            || $parts['path'] === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && (int) $parts['port'] !== 443)
        ) {
            throw new GatewayQrException('URL action QR Midtrans tidak valid.');
        }

        return $url;
    }

    /**
     * @return array{status: int, content_type: string|null, body: string}
     */
    private function requestQrImage(string $url, string $serverKey): array
    {
        $response = Http::withHeaders([
            'Accept' => 'image/png',
            'Authorization' => 'Basic '.base64_encode($serverKey.':'),
        ])->withOptions([
            'allow_redirects' => false,
            'connect_timeout' => 5,
            'timeout' => 10,
        ])->get($url);

        return [
            'status' => $response->status(),
            'content_type' => $response->header('Content-Type'),
            'body' => $response->body(),
        ];
    }

    private function isDefinitiveFailureCode(int $code): bool
    {
        return in_array($code, [400, 401, 402, 403, 404, 405, 410, 422], true);
    }

    private function scalarString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    /**
     * @param  callable(): mixed  $callback
     */
    private function withMidtransConfig(
        callable $callback,
        ?string $idempotencyKey = null,
        bool $applyChargeTimeouts = false
    ): mixed {
        $serverKey = $this->resolveServerKey();

        if ($serverKey === null || $serverKey === '') {
            throw new GatewayDefinitiveException('Server key Midtrans belum dikonfigurasi.');
        }

        $previous = $this->snapshotMidtransConfig();

        try {
            Config::$serverKey = $serverKey;
            Config::$clientKey = (string) config('midtrans.client_key');
            Config::$isProduction = (bool) config('midtrans.is_production', false);
            Config::$isSanitized = true;
            Config::$is3ds = true;
            Config::$paymentIdempotencyKey = $idempotencyKey;
            Config::$curlOptions = $this->buildMidtransCurlOptions(
                is_array($previous['curlOptions']) ? $previous['curlOptions'] : [],
                $applyChargeTimeouts,
                $idempotencyKey !== null
            );

            return $callback();
        } finally {
            $this->restoreMidtransConfig($previous);
        }
    }

    /**
     * @return array{
     *     serverKey: mixed,
     *     clientKey: mixed,
     *     isProduction: mixed,
     *     isSanitized: mixed,
     *     is3ds: mixed,
     *     paymentIdempotencyKey: mixed,
     *     curlOptions: mixed
     * }
     */
    private function snapshotMidtransConfig(): array
    {
        return [
            'serverKey' => Config::$serverKey,
            'clientKey' => Config::$clientKey,
            'isProduction' => Config::$isProduction,
            'isSanitized' => Config::$isSanitized,
            'is3ds' => Config::$is3ds,
            'paymentIdempotencyKey' => Config::$paymentIdempotencyKey,
            'curlOptions' => Config::$curlOptions,
        ];
    }

    /**
     * @param  array{
     *     serverKey: mixed,
     *     clientKey: mixed,
     *     isProduction: mixed,
     *     isSanitized: mixed,
     *     is3ds: mixed,
     *     paymentIdempotencyKey: mixed,
     *     curlOptions: mixed
     * }  $previous
     */
    private function restoreMidtransConfig(array $previous): void
    {
        Config::$serverKey = $previous['serverKey'];
        Config::$clientKey = $previous['clientKey'];
        Config::$isProduction = $previous['isProduction'];
        Config::$isSanitized = $previous['isSanitized'];
        Config::$is3ds = $previous['is3ds'];
        Config::$paymentIdempotencyKey = $previous['paymentIdempotencyKey'];
        Config::$curlOptions = $previous['curlOptions'];
    }

    /**
     * @param  array<int|string, mixed>  $curlOptions
     * @return array<int|string, mixed>
     */
    private function buildMidtransCurlOptions(
        array $curlOptions,
        bool $applyChargeTimeouts,
        bool $hasIdempotencyKey
    ): array {
        if ($applyChargeTimeouts) {
            $curlOptions[CURLOPT_CONNECTTIMEOUT] = 5;
            $curlOptions[CURLOPT_TIMEOUT] = 30;
        }

        if ($curlOptions === []) {
            return [];
        }

        $headers = $curlOptions[CURLOPT_HTTPHEADER] ?? [];

        if (! is_array($headers)) {
            $headers = [$headers];
        }

        if (
            $headers === []
            && ! $hasIdempotencyKey
            && ! Config::$appendNotifUrl
            && ! Config::$overrideNotifUrl
        ) {
            $headers = ['Accept: application/json'];
        }

        if ($headers !== []) {
            $curlOptions[CURLOPT_HTTPHEADER] = $headers;
        }

        return $curlOptions;
    }

    private function chargeIdempotencyKey(string $orderId): string
    {
        return 'qris-'.substr(hash('sha256', 'midtrans-qris-charge:'.$orderId), 0, 41);
    }

    private function resolveServerKey(): ?string
    {
        if ($this->serverKey !== null) {
            return $this->serverKey;
        }

        $serverKey = config('midtrans.server_key');

        return is_string($serverKey) ? $serverKey : null;
    }
}
