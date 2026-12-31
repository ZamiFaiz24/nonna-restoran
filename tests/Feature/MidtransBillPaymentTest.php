<?php

namespace Tests\Feature;

use App\Exceptions\GatewayAmbiguousException;
use App\Exceptions\GatewayDefinitiveException;
use App\Exceptions\GatewayQrException;
use App\Models\Bill;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\User;
use App\Services\BillService;
use App\Services\MidtransGateway;
use App\Services\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Midtrans\Config;
use Tests\TestCase;

class MidtransBillPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'test-midtrans-server-key';

    private const TEST_PNG = "\x89PNG\r\n\x1a\n".'test-png-body';

    public function test_online_payment_rejects_unknown_token_and_paid_bill(): void
    {
        $gateway = $this->fakeGateway();
        $this->app->instance(PaymentGateway::class, $gateway);

        $this->postJson(route('bill.pay', ['token' => (string) Str::uuid()]))
            ->assertNotFound();

        $paidBill = $this->makeBill([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->postJson(route('bill.pay', ['token' => $paidBill->access_token]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tagihan ini tidak dapat dibayar.');

        $this->assertCount(0, $gateway->chargeRequests);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_online_payment_uses_bill_total_and_recovers_same_pending_transaction(): void
    {
        $gateway = $this->fakeGateway();
        $this->app->instance(PaymentGateway::class, $gateway);

        $bill = $this->makeBill();

        $response = $this->postJson(route('bill.pay', ['token' => $bill->access_token]), [
            'amount' => 1,
            'gross_amount' => 1,
        ]);

        $expectedJson = [
            'transaction_id' => 'trx-core-test-001',
            'qr_image' => $gateway->qrImage,
            'payment_url' => null,
        ];

        $response->assertOk()->assertExactJson($expectedJson);

        $this->assertCount(1, $gateway->chargeRequests);
        $this->assertSame($bill->total, $gateway->chargeRequests[0]['amount']);
        $this->assertSame($gateway->qrUrl, $gateway->fetchRequests[0]);

        $payment = Payment::query()->sole();

        $this->assertSame($bill->id, $payment->bill_id);
        $this->assertNull($payment->order_id);
        $this->assertSame('gateway', $payment->method);
        $this->assertSame($bill->total, $payment->amount);
        $this->assertSame('pending', $payment->status);
        $this->assertSame($gateway->chargeRequests[0]['orderId'], $payment->reference);
        $this->assertSame('trx-core-test-001', $payment->gateway_transaction_id);
        $this->assertSame($gateway->qrUrl, $payment->gateway_qr_url);
        $this->assertNull($payment->paid_at);

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertOk()
            ->assertExactJson($expectedJson);

        $this->assertCount(1, $gateway->chargeRequests);
        $this->assertCount(2, $gateway->fetchRequests);
        $this->assertSame($gateway->qrUrl, $gateway->fetchRequests[1]);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_core_api_qris_response_maps_to_public_json_contract_without_exposing_secret(): void
    {
        $fetchUrl = null;

        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            function (array $params): object {
                return (object) [
                    'status_code' => '201',
                    'status_message' => 'QRIS transaction is created',
                    'transaction_id' => '0d8178e1-c6c7-4ab4-81a6-893be9d924ab',
                    'order_id' => $params['transaction_details']['order_id'],
                    'gross_amount' => '28750.00',
                    'payment_type' => 'qris',
                    'transaction_status' => 'pending',
                    'actions' => [
                        [
                            'name' => 'generate-qr-code',
                            'method' => 'GET',
                            'url' => 'https://api.sandbox.midtrans.com/v2/qris/0d8178e1-c6c7-4ab4-81a6-893be9d924ab/qr-code',
                        ],
                        [
                            'name' => 'generate-qr-code-v2',
                            'method' => 'GET',
                            'url' => 'https://api.sandbox.midtrans.com/v4/qris/A120250718094848HaVD2xS9VKID/qr-code',
                        ],
                    ],
                ];
            },
            function (string $url, string $serverKey) use (&$fetchUrl): array {
                $fetchUrl = $url;

                return [
                    'status' => 200,
                    'content_type' => 'image/png',
                    'body' => self::TEST_PNG,
                ];
            },
            fn (): array => $this->fail('Status API should not be called for a new charge.')
        );

        $this->app->instance(PaymentGateway::class, $gateway);
        $bill = $this->makeBill();

        $response = $this->postJson(route('bill.pay', ['token' => $bill->access_token]), [
            'amount' => 1,
        ]);

        $response->assertOk()->assertExactJson([
            'transaction_id' => '0d8178e1-c6c7-4ab4-81a6-893be9d924ab',
            'qr_image' => 'data:image/png;base64,'.base64_encode(self::TEST_PNG),
            'payment_url' => null,
        ]);

        $this->assertStringNotContainsString(self::SERVER_KEY, (string) $response->getContent());
        $this->assertSame(
            'https://api.sandbox.midtrans.com/v4/qris/A120250718094848HaVD2xS9VKID/qr-code',
            $fetchUrl
        );

        $payment = Payment::query()->sole();
        $this->assertSame($bill->total, $payment->amount);
        $this->assertSame('0d8178e1-c6c7-4ab4-81a6-893be9d924ab', $payment->gateway_transaction_id);
        $this->assertSame($fetchUrl, $payment->gateway_qr_url);
    }

    public function test_qr_fetch_failure_keeps_payment_pending_and_retry_recovers_same_transaction(): void
    {
        $gateway = $this->fakeGateway();
        $gateway->fetchException = new GatewayQrException('Gagal mengambil gambar QR dari Midtrans.');
        $this->app->instance(PaymentGateway::class, $gateway);

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(503)
            ->assertJsonPath('message', 'QR pembayaran belum dapat ditampilkan. Silakan coba lagi; transaksi yang sama akan digunakan.');

        $payment = Payment::query()->sole();

        $this->assertSame('pending', $payment->status);
        $this->assertSame('trx-core-test-001', $payment->gateway_transaction_id);
        $this->assertSame($gateway->qrUrl, $payment->gateway_qr_url);
        $this->assertNull($payment->paid_at);
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertNull($bill->paid_at);
        $this->assertSame('unpaid', $order->refresh()->payment_status);
        $this->assertCount(1, $gateway->chargeRequests);
        $this->assertCount(1, $gateway->fetchRequests);

        $gateway->fetchException = null;

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertOk()
            ->assertExactJson([
                'transaction_id' => 'trx-core-test-001',
                'qr_image' => $gateway->qrImage,
                'payment_url' => null,
            ]);

        $this->assertCount(1, $gateway->chargeRequests);
        $this->assertCount(2, $gateway->fetchRequests);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('pending', $payment->refresh()->status);
    }

    public function test_invalid_qr_action_after_charge_keeps_payment_pending_and_does_not_charge_again(): void
    {
        $chargeCalls = 0;
        $fetchCalls = 0;
        $statusCalls = 0;

        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            function (array $params) use (&$chargeCalls): object {
                $chargeCalls++;

                return (object) [
                    'status_code' => '201',
                    'transaction_id' => 'trx-invalid-action',
                    'order_id' => $params['transaction_details']['order_id'],
                    'transaction_status' => 'pending',
                    'actions' => [
                        [
                            'name' => 'generate-qr-code',
                            'method' => 'GET',
                            'url' => 'https://evil.example/v2/qris/trx-invalid-action/qr-code',
                        ],
                    ],
                ];
            },
            function (string $url, string $serverKey) use (&$fetchCalls): array {
                $fetchCalls++;
                $this->fail('QR fetch should not be called for an invalid action host.');
            },
            function (string $orderId) use (&$statusCalls): array {
                $statusCalls++;

                return [
                    'found' => true,
                    'order_id' => $orderId,
                    'transaction_id' => 'trx-invalid-action',
                    'transaction_status' => 'pending',
                    'status_code' => '200',
                    'gross_amount' => '28750.00',
                    'fraud_status' => 'accept',
                    'qr_url' => null,
                ];
            }
        );

        $this->app->instance(PaymentGateway::class, $gateway);

        $bill = $this->makeBill();

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Transaksi pembayaran online sudah dibuat, tetapi QR belum dapat ditampilkan. Silakan coba lagi untuk memulihkan QR yang sama.');

        $payment = Payment::query()->sole();

        $this->assertSame('pending', $payment->status);
        $this->assertSame('trx-invalid-action', $payment->gateway_transaction_id);
        $this->assertNull($payment->gateway_qr_url);
        $this->assertSame(1, $chargeCalls);
        $this->assertSame(0, $fetchCalls);

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Transaksi pembayaran online masih menunggu penyelesaian, tetapi QR belum tersedia. Silakan coba lagi beberapa saat lagi.');

        $this->assertSame(1, $chargeCalls);
        $this->assertSame(0, $fetchCalls);
        $this->assertSame(1, $statusCalls);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('pending', $payment->refresh()->status);
    }

    public function test_second_request_during_in_flight_charge_does_not_fail_payment_or_unlock_manual_payment(): void
    {
        $kasir = User::factory()->kasir()->create();
        $gateway = $this->fakeGateway();
        $gateway->statusResponse = ['found' => false];
        $this->app->instance(PaymentGateway::class, $gateway);

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();
        $secondResponse = null;
        $manualBlocked = false;

        $gateway->onCharge = function (string $orderId, int $amount) use (&$secondResponse, &$manualBlocked, $bill, $kasir): void {
            $secondResponse = $this->postJson(route('bill.pay', ['token' => $bill->access_token]));

            try {
                app(BillService::class)->pay($bill, [[
                    'method' => 'cash',
                    'amount' => $bill->total,
                    'tendered_amount' => $bill->total,
                ]], $kasir);
            } catch (\RuntimeException $exception) {
                $manualBlocked = str_contains(
                    $exception->getMessage(),
                    'Masih ada transaksi pembayaran online yang menunggu penyelesaian.'
                );
            }
        };

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertOk()
            ->assertJsonPath('transaction_id', 'trx-core-test-001');

        $this->assertNotNull($secondResponse);
        $secondResponse->assertStatus(503)
            ->assertJsonPath('message', 'Pembayaran online sedang diproses. Silakan coba lagi beberapa saat lagi.');
        $this->assertTrue($manualBlocked);
        $this->assertCount(1, $gateway->chargeRequests);
        $this->assertCount(0, $gateway->statusRequests);
        $this->assertDatabaseCount('payments', 1);

        $payment = Payment::query()->sole();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('trx-core-test-001', $payment->gateway_transaction_id);
        $this->assertSame($gateway->qrUrl, $payment->gateway_qr_url);
        $this->assertNull($payment->gateway_charge_token);
        $this->assertNull($payment->gateway_charge_lease_until);
        $this->assertNull($payment->overpayment_detected_at);
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertSame('unpaid', $order->refresh()->payment_status);
    }

    public function test_midtrans_gateway_uses_verified_qr_action_priority_and_stable_idempotency_key(): void
    {
        $capturedKeys = [];
        $previousIdempotencyKey = Config::$paymentIdempotencyKey;

        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            function (array $params) use (&$capturedKeys): object {
                $capturedKeys[] = Config::$paymentIdempotencyKey;

                return (object) [
                    'status_code' => '201',
                    'transaction_id' => 'trx-priority-test',
                    'actions' => [
                        [
                            'name' => 'generate-qr-code',
                            'method' => 'GET',
                            'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-priority-test/qr-code',
                        ],
                        [
                            'name' => 'generate-qr-code-v2',
                            'method' => 'GET',
                            'url' => 'https://api.sandbox.midtrans.com/v4/qris/trx-priority-test/qr-code',
                        ],
                    ],
                ];
            },
            fn (): array => $this->fail('QR fetch should not be called by createPayment.'),
            fn (): array => $this->fail('Status API should not be called by createPayment.')
        );

        $first = $gateway->createPayment('BILL-30-TEST', 15000);
        $second = $gateway->createPayment('BILL-30-TEST', 15000);

        $this->assertSame('https://api.sandbox.midtrans.com/v4/qris/trx-priority-test/qr-code', $first['qr_url']);
        $this->assertSame($first['qr_url'], $second['qr_url']);
        $this->assertCount(2, $capturedKeys);
        $this->assertIsString($capturedKeys[0]);
        $this->assertNotSame('', $capturedKeys[0]);
        $this->assertSame($capturedKeys[0], $capturedKeys[1]);
        $this->assertLessThanOrEqual(46, strlen($capturedKeys[0]));
        $this->assertStringNotContainsString(self::SERVER_KEY, $capturedKeys[0]);
        $this->assertSame($previousIdempotencyKey, Config::$paymentIdempotencyKey);
    }

    public function test_midtrans_gateway_restores_static_config_after_charge_success_and_failure(): void
    {
        $previous = $this->snapshotStaticMidtransConfig();

        config([
            'midtrans.client_key' => 'test-midtrans-client-key',
            'midtrans.is_production' => false,
        ]);

        Config::$serverKey = 'caller-server-key';
        Config::$clientKey = 'caller-client-key';
        Config::$isProduction = true;
        Config::$isSanitized = false;
        Config::$is3ds = false;
        Config::$paymentIdempotencyKey = 'caller-idempotency-key';
        Config::$appendNotifUrl = null;
        Config::$overrideNotifUrl = null;
        Config::$curlOptions = [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 99,
            CURLOPT_TIMEOUT => 99,
            CURLOPT_HTTPHEADER => ['X-Caller: keep'],
        ];

        $callerConfig = $this->snapshotStaticMidtransConfig();

        try {
            // Fake seam memverifikasi state Config yang disiapkan; pengiriman header nyata SDK tetap perlu verifikasi sandbox.
            $captured = null;
            $gateway = new MidtransGateway(
                self::SERVER_KEY,
                function (array $params) use (&$captured): object {
                    $captured = [
                        'serverKey' => Config::$serverKey,
                        'clientKey' => Config::$clientKey,
                        'isProduction' => Config::$isProduction,
                        'isSanitized' => Config::$isSanitized,
                        'is3ds' => Config::$is3ds,
                        'paymentIdempotencyKey' => Config::$paymentIdempotencyKey,
                        'curlOptions' => Config::$curlOptions,
                    ];

                    return (object) [
                        'status_code' => '201',
                        'transaction_id' => 'trx-static-success',
                        'actions' => [[
                            'name' => 'generate-qr-code-v2',
                            'method' => 'GET',
                            'url' => 'https://api.sandbox.midtrans.com/v4/qris/trx-static-success/qr-code',
                        ]],
                    ];
                },
                fn (): array => $this->fail('QR fetch should not be called by createPayment.'),
                fn (): array => $this->fail('Status API should not be called by createPayment.')
            );

            $gateway->createPayment('BILL-STATIC-1', 15000);

            $this->assertNotNull($captured);
            $this->assertSame(self::SERVER_KEY, $captured['serverKey']);
            $this->assertSame('test-midtrans-client-key', $captured['clientKey']);
            $this->assertFalse($captured['isProduction']);
            $this->assertTrue($captured['isSanitized']);
            $this->assertTrue($captured['is3ds']);
            $this->assertSame(
                'qris-'.substr(hash('sha256', 'midtrans-qris-charge:BILL-STATIC-1'), 0, 41),
                $captured['paymentIdempotencyKey']
            );
            $this->assertSame(5, $captured['curlOptions'][CURLOPT_CONNECTTIMEOUT]);
            $this->assertSame(30, $captured['curlOptions'][CURLOPT_TIMEOUT]);
            $this->assertTrue($captured['curlOptions'][CURLOPT_FOLLOWLOCATION]);
            $this->assertSame(['X-Caller: keep'], $captured['curlOptions'][CURLOPT_HTTPHEADER]);
            $this->assertSame($callerConfig, $this->snapshotStaticMidtransConfig());

            $failureCapturedKey = null;
            $failingGateway = new MidtransGateway(
                self::SERVER_KEY,
                function () use (&$failureCapturedKey): never {
                    $failureCapturedKey = Config::$paymentIdempotencyKey;

                    throw new \Exception('Connection timed out', 28);
                },
                fn (): array => $this->fail('QR fetch should not be called when charge fails.')
            );

            try {
                $failingGateway->createPayment('BILL-STATIC-2', 15000);
                $this->fail('A timeout charge should remain ambiguous.');
            } catch (GatewayAmbiguousException $exception) {
                $this->assertSame('Status pembuatan transaksi QRIS belum dapat dipastikan.', $exception->getMessage());
            }

            $this->assertSame(
                'qris-'.substr(hash('sha256', 'midtrans-qris-charge:BILL-STATIC-2'), 0, 41),
                $failureCapturedKey
            );
            $this->assertSame($callerConfig, $this->snapshotStaticMidtransConfig());
        } finally {
            $this->restoreStaticMidtransConfig($previous);
        }
    }

    public function test_midtrans_gateway_restores_static_config_after_status_check_success_and_failure(): void
    {
        $previous = $this->snapshotStaticMidtransConfig();

        config([
            'midtrans.client_key' => 'test-midtrans-client-key',
            'midtrans.is_production' => false,
        ]);

        Config::$serverKey = 'caller-server-key';
        Config::$clientKey = 'caller-client-key';
        Config::$isProduction = true;
        Config::$isSanitized = false;
        Config::$is3ds = false;
        Config::$paymentIdempotencyKey = 'caller-idempotency-key';
        Config::$appendNotifUrl = null;
        Config::$overrideNotifUrl = null;
        Config::$curlOptions = [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 99,
        ];

        $callerConfig = $this->snapshotStaticMidtransConfig();

        try {
            $captured = null;
            $gateway = new MidtransGateway(
                self::SERVER_KEY,
                fn (): never => $this->fail('Charge should not be called from status check.'),
                fn (): array => $this->fail('QR fetch should not be called from status check.'),
                function (string $orderId) use (&$captured): object {
                    $captured = [
                        'serverKey' => Config::$serverKey,
                        'clientKey' => Config::$clientKey,
                        'isProduction' => Config::$isProduction,
                        'isSanitized' => Config::$isSanitized,
                        'is3ds' => Config::$is3ds,
                        'paymentIdempotencyKey' => Config::$paymentIdempotencyKey,
                        'curlOptions' => Config::$curlOptions,
                    ];

                    return (object) [
                        'status_code' => '200',
                        'order_id' => $orderId,
                        'transaction_id' => 'trx-static-status',
                        'transaction_status' => 'pending',
                        'gross_amount' => '15000.00',
                        'fraud_status' => 'accept',
                    ];
                }
            );

            $status = $gateway->getTransactionStatus('BILL-STATIC-STATUS');

            $this->assertTrue($status['found']);
            $this->assertNotNull($captured);
            $this->assertSame(self::SERVER_KEY, $captured['serverKey']);
            $this->assertSame('test-midtrans-client-key', $captured['clientKey']);
            $this->assertFalse($captured['isProduction']);
            $this->assertTrue($captured['isSanitized']);
            $this->assertTrue($captured['is3ds']);
            $this->assertNull($captured['paymentIdempotencyKey']);
            $this->assertTrue($captured['curlOptions'][CURLOPT_FOLLOWLOCATION]);
            $this->assertSame(99, $captured['curlOptions'][CURLOPT_TIMEOUT]);
            $this->assertSame(['Accept: application/json'], $captured['curlOptions'][CURLOPT_HTTPHEADER]);
            $this->assertSame($callerConfig, $this->snapshotStaticMidtransConfig());

            $failingGateway = new MidtransGateway(
                self::SERVER_KEY,
                fn (): never => $this->fail('Charge should not be called from status check.'),
                fn (): array => $this->fail('QR fetch should not be called from status check.'),
                fn (): never => throw new \Exception('Connection timed out', 28)
            );

            try {
                $failingGateway->getTransactionStatus('BILL-STATIC-STATUS-FAIL');
                $this->fail('A timeout status check should remain ambiguous.');
            } catch (GatewayAmbiguousException $exception) {
                $this->assertSame('Status transaksi Midtrans belum dapat diperiksa.', $exception->getMessage());
            }

            $this->assertSame($callerConfig, $this->snapshotStaticMidtransConfig());
        } finally {
            $this->restoreStaticMidtransConfig($previous);
        }
    }

    public function test_midtrans_gateway_uses_core_api_qris_charge_and_fetches_png_action(): void
    {
        $capturedParams = null;
        $capturedQrUrl = null;
        $capturedServerKey = null;

        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            function (array $params) use (&$capturedParams): object {
                $capturedParams = $params;

                return (object) [
                    'status_code' => '201',
                    'status_message' => 'QRIS transaction is created',
                    'transaction_id' => '0d8178e1-c6c7-4ab4-81a6-893be9d924ab',
                    'order_id' => 'BILL-9-TEST',
                    'gross_amount' => '28750.00',
                    'payment_type' => 'qris',
                    'transaction_status' => 'pending',
                    'actions' => [
                        [
                            'name' => 'generate-qr-code',
                            'method' => 'GET',
                            'url' => 'https://api.sandbox.midtrans.com/v2/qris/0d8178e1-c6c7-4ab4-81a6-893be9d924ab/qr-code',
                        ],
                        [
                            'name' => 'generate-qr-code-v2',
                            'method' => 'GET',
                            'url' => 'https://api.sandbox.midtrans.com/v4/qris/A120250718094848HaVD2xS9VKID/qr-code',
                        ],
                    ],
                ];
            },
            function (string $url, string $serverKey) use (&$capturedQrUrl, &$capturedServerKey): array {
                $capturedQrUrl = $url;
                $capturedServerKey = $serverKey;

                return [
                    'status' => 200,
                    'content_type' => 'image/png',
                    'body' => self::TEST_PNG,
                ];
            }
        );

        $charge = $gateway->createPayment('BILL-9-TEST', 28750);

        $this->assertSame('0d8178e1-c6c7-4ab4-81a6-893be9d924ab', $charge['transaction_id']);
        $this->assertSame('https://api.sandbox.midtrans.com/v4/qris/A120250718094848HaVD2xS9VKID/qr-code', $charge['qr_url']);
        $this->assertArrayNotHasKey('qr_string', $charge);
        $this->assertNull($charge['payment_url']);
        $this->assertIsArray($capturedParams);
        $this->assertSame('qris', $capturedParams['payment_type']);
        $this->assertSame('BILL-9-TEST', $capturedParams['transaction_details']['order_id']);
        $this->assertSame(28750, $capturedParams['transaction_details']['gross_amount']);
        $this->assertSame(1, $capturedParams['item_details'][0]['quantity']);
        $this->assertSame(28750, $capturedParams['item_details'][0]['price']);

        $dataUri = $gateway->fetchQrImage($charge['qr_url']);

        $this->assertSame('data:image/png;base64,'.base64_encode(self::TEST_PNG), $dataUri);
        $this->assertSame($charge['qr_url'], $capturedQrUrl);
        $this->assertSame(self::SERVER_KEY, $capturedServerKey);
    }

    public function test_midtrans_gateway_fetches_qr_with_basic_auth_via_http_fake(): void
    {
        $png = self::TEST_PNG;
        $qrUrl = 'https://api.sandbox.midtrans.com/v2/qris/trx-http/qr-code';

        Http::fake([
            $qrUrl => Http::response($png, 200, ['Content-Type' => 'image/png']),
        ]);

        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (array $params): object => (object) [
                'status_code' => '201',
                'transaction_id' => 'trx-http',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => $qrUrl,
                    ],
                ],
            ]
        );

        $charge = $gateway->createPayment('BILL-11-TEST', 15000);
        $dataUri = $gateway->fetchQrImage($charge['qr_url']);

        $this->assertSame('data:image/png;base64,'.base64_encode($png), $dataUri);

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === $qrUrl
            && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SERVER_KEY.':'))
            && $request->hasHeader('Accept', 'image/png'));
    }

    public function test_midtrans_gateway_requires_verified_qr_action_and_does_not_assume_qr_string(): void
    {
        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (array $params): object => (object) [
                'status_code' => '201',
                'transaction_id' => 'trx-string-only',
                'qr_string' => '00020101021226670016COM.NOBUBANK.WWW',
            ],
            fn (): array => $this->fail('QR fetch should not be called when no QR action exists.')
        );

        try {
            $gateway->createPayment('BILL-12-TEST', 15000);
            $this->fail('Response without a verified QR action should fail.');
        } catch (GatewayQrException $exception) {
            $this->assertSame('Respons Midtrans tidak memiliki action QR yang valid.', $exception->getMessage());
            $this->assertSame('trx-string-only', $exception->transactionId);
        }
    }

    public function test_midtrans_gateway_rejects_invalid_qr_action_urls(): void
    {
        $invalidUrls = [
            'http://api.sandbox.midtrans.com/v2/qris/trx/qr-code',
            'https://evil.example/v2/qris/trx/qr-code',
            'https://api.midtrans.com/v2/qris/trx/qr-code',
            'https://api.sandbox.midtrans.com:8443/v2/qris/trx/qr-code',
        ];

        foreach ($invalidUrls as $invalidUrl) {
            $gateway = new MidtransGateway(
                self::SERVER_KEY,
                fn (array $params): object => (object) [
                    'status_code' => '201',
                    'transaction_id' => 'trx-bad-url',
                    'actions' => [
                        [
                            'name' => 'generate-qr-code',
                            'method' => 'GET',
                            'url' => $invalidUrl,
                        ],
                    ],
                ],
                fn (): array => $this->fail('QR fetch should not be called for an invalid URL.')
            );

            try {
                $gateway->createPayment('BILL-13-TEST', 15000);
                $this->fail('Invalid QR action URL should be rejected: '.$invalidUrl);
            } catch (GatewayQrException $exception) {
                $this->assertStringContainsString('URL action QR Midtrans tidak valid.', $exception->getMessage());
                $this->assertSame('trx-bad-url', $exception->transactionId);
            }
        }
    }

    public function test_midtrans_gateway_accepts_production_qr_host_in_production_mode(): void
    {
        config(['midtrans.is_production' => true]);

        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (array $params): object => (object) [
                'status_code' => '201',
                'transaction_id' => 'trx-prod',
                'actions' => [
                    [
                        'name' => 'generate-qr-code-v2',
                        'method' => 'GET',
                        'url' => 'https://api.midtrans.com/v4/qris/trx-prod/qr-code',
                    ],
                ],
            ],
            fn (string $url, string $serverKey): array => [
                'status' => 200,
                'content_type' => 'image/png',
                'body' => self::TEST_PNG,
            ]
        );

        $charge = $gateway->createPayment('BILL-19-TEST', 15000);

        $this->assertSame('trx-prod', $charge['transaction_id']);
        $this->assertSame('https://api.midtrans.com/v4/qris/trx-prod/qr-code', $charge['qr_url']);
        $this->assertSame(
            'data:image/png;base64,'.base64_encode(self::TEST_PNG),
            $gateway->fetchQrImage($charge['qr_url'])
        );
    }

    public function test_midtrans_gateway_rejects_non_get_qr_action_and_non_png_response(): void
    {
        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (array $params): object => (object) [
                'status_code' => '201',
                'transaction_id' => 'trx-post-action',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'POST',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-post-action/qr-code',
                    ],
                ],
            ],
            fn (): array => $this->fail('QR fetch should not be called for a non-GET action.')
        );

        try {
            $gateway->createPayment('BILL-14-TEST', 15000);
            $this->fail('Non-GET QR action should be rejected.');
        } catch (GatewayQrException $exception) {
            $this->assertStringContainsString('tidak menggunakan metode GET', $exception->getMessage());
            $this->assertSame('trx-post-action', $exception->transactionId);
        }

        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (array $params): object => (object) [
                'status_code' => '201',
                'transaction_id' => 'trx-html-qr',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-html-qr/qr-code',
                    ],
                ],
            ],
            fn (): array => [
                'status' => 200,
                'content_type' => 'text/html',
                'body' => '<html>not png</html>',
            ]
        );

        $charge = $gateway->createPayment('BILL-15-TEST', 15000);

        $this->expectException(GatewayQrException::class);
        $this->expectExceptionMessage('Respons gambar QR Midtrans bukan PNG.');

        $gateway->fetchQrImage($charge['qr_url']);
    }

    public function test_midtrans_gateway_fails_with_transaction_id_when_no_qr_source_exists(): void
    {
        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (array $params): object => (object) [
                'status_code' => '201',
                'transaction_id' => 'trx-without-qr',
            ],
            fn (): array => $this->fail('QR fetch should not be called without a QR action.')
        );

        try {
            $gateway->createPayment('BILL-16-TEST', 15000);
            $this->fail('Response without QR source should fail.');
        } catch (GatewayQrException $exception) {
            $this->assertSame('Respons Midtrans tidak memiliki action QR yang valid.', $exception->getMessage());
            $this->assertSame('trx-without-qr', $exception->transactionId);
        }
    }

    public function test_midtrans_gateway_classifies_definitive_and_ambiguous_charge_errors(): void
    {
        $definitiveGateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (): never => throw new \Exception('Unauthorized', 401),
            fn (): array => $this->fail('QR fetch should not be called when charge fails.')
        );

        try {
            $definitiveGateway->createPayment('BILL-17-TEST', 15000);
            $this->fail('401 charge should be definitive.');
        } catch (GatewayDefinitiveException $exception) {
            $this->assertSame('Midtrans menolak pembuatan transaksi QRIS.', $exception->getMessage());
        }

        foreach ([0, 202, 408, 406, 500] as $errorCode) {
            $ambiguousGateway = new MidtransGateway(
                self::SERVER_KEY,
                fn (): never => throw new \Exception('Temporary failure', $errorCode),
                fn (): array => $this->fail('QR fetch should not be called when charge fails.')
            );

            try {
                $ambiguousGateway->createPayment('BILL-18-TEST', 15000);
                $this->fail('Ambiguous charge error should be classified as ambiguous: '.$errorCode);
            } catch (GatewayAmbiguousException $exception) {
                $this->assertSame('Status pembuatan transaksi QRIS belum dapat dipastikan.', $exception->getMessage());
            }
        }

        // Respons fake ini hanya menguji klasifikasi lokal aplikasi; perilaku 202 provider nyata tetap perlu verifikasi sandbox.
        $onProcessGateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (): object => (object) [
                'status_code' => '202',
                'status_message' => 'Request is still in process.',
            ],
            fn (): array => $this->fail('QR fetch should not be called while charge is still in process.')
        );

        try {
            $onProcessGateway->createPayment('BILL-19-TEST', 15000);
            $this->fail('A 202 response without a transaction_id should remain ambiguous.');
        } catch (GatewayAmbiguousException $exception) {
            $this->assertSame('Respons Midtrans tidak memiliki transaction_id yang valid.', $exception->getMessage());
        }
    }

    public function test_gateway_definitive_failure_marks_pending_payment_failed_and_allows_new_charge(): void
    {
        $gateway = $this->fakeGateway();
        $gateway->chargeException = new GatewayDefinitiveException('Midtrans menolak pembuatan transaksi QRIS.');
        $this->app->instance(PaymentGateway::class, $gateway);

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(502)
            ->assertJsonPath('message', 'Gagal membuat transaksi pembayaran online.');

        $firstPayment = Payment::query()->sole();

        $this->assertSame('failed', $firstPayment->status);
        $this->assertNull($firstPayment->paid_at);
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertNull($bill->paid_at);
        $this->assertSame('unpaid', $order->refresh()->payment_status);
        $this->assertCount(1, $gateway->chargeRequests);

        $gateway->chargeException = null;

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertOk()
            ->assertJsonPath('transaction_id', 'trx-core-test-001');

        $this->assertDatabaseCount('payments', 2);
        $this->assertSame('failed', $firstPayment->refresh()->status);
        $this->assertSame('pending', Payment::query()->latest('id')->firstOrFail()->status);
        $this->assertCount(2, $gateway->chargeRequests);
    }

    public function test_gateway_ambiguous_failure_keeps_payment_pending_and_retry_does_not_charge_again(): void
    {
        $gateway = $this->fakeGateway();
        $gateway->chargeException = new GatewayAmbiguousException('Status pembuatan transaksi QRIS belum dapat dipastikan.');
        $this->app->instance(PaymentGateway::class, $gateway);

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.');

        $payment = Payment::query()->sole();

        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->gateway_transaction_id);
        $this->assertNull($payment->paid_at);
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertSame('unpaid', $order->refresh()->payment_status);
        $this->assertCount(1, $gateway->chargeRequests);

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Transaksi pembayaran online masih menunggu penyelesaian, tetapi QR belum tersedia. Silakan coba lagi beberapa saat lagi.');

        $this->assertCount(1, $gateway->chargeRequests);
        $this->assertCount(1, $gateway->statusRequests);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('pending', $payment->refresh()->status);
        $this->assertSame('trx-core-test-001', $payment->gateway_transaction_id);
    }

    public function test_midtrans_gateway_maps_get_status_response_and_not_found(): void
    {
        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (): never => $this->fail('Charge should not be called from status check.'),
            fn (): never => $this->fail('QR fetch should not be called from status check.'),
            fn (string $orderId): object => (object) [
                'status_code' => '200',
                'order_id' => $orderId,
                'transaction_id' => 'trx-status-001',
                'transaction_status' => 'settlement',
                'gross_amount' => '15000.00',
                'fraud_status' => 'accept',
            ]
        );

        $status = $gateway->getTransactionStatus('BILL-20-TEST');

        $this->assertTrue($status['found']);
        $this->assertSame('BILL-20-TEST', $status['order_id']);
        $this->assertSame('trx-status-001', $status['transaction_id']);
        $this->assertSame('settlement', $status['transaction_status']);
        $this->assertSame('200', $status['status_code']);
        $this->assertSame('15000.00', $status['gross_amount']);
        $this->assertNull($status['qr_url']);

        $notFoundGateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (): never => $this->fail('Charge should not be called from status check.'),
            fn (): never => $this->fail('QR fetch should not be called from status check.'),
            fn (): never => throw new \Exception('The requested resource is not found', 404)
        );

        $this->assertFalse($notFoundGateway->getTransactionStatus('BILL-21-TEST')['found']);
    }

    public function test_midtrans_gateway_classifies_ambiguous_get_status_error(): void
    {
        $gateway = new MidtransGateway(
            self::SERVER_KEY,
            fn (): never => $this->fail('Charge should not be called from status check.'),
            fn (): never => $this->fail('QR fetch should not be called from status check.'),
            fn (): never => throw new \Exception('Connection timed out', 28)
        );

        $this->expectException(GatewayAmbiguousException::class);
        $this->expectExceptionMessage('Status transaksi Midtrans belum dapat diperiksa.');

        $gateway->getTransactionStatus('BILL-22-TEST');
    }

    public function test_ambiguous_charge_reconciled_as_paid_through_status_api_without_recharging(): void
    {
        $gateway = $this->fakeGateway();
        $gateway->chargeException = new GatewayAmbiguousException('Timeout.');
        $this->app->instance(PaymentGateway::class, $gateway);

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(503);

        $payment = Payment::query()->sole();
        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->gateway_transaction_id);

        $gateway->statusResponse = [
            'found' => true,
            'transaction_id' => 'trx-reconciled-paid',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => '28750.00',
            'fraud_status' => 'accept',
            'qr_url' => null,
        ];

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tagihan ini sudah dibayar.');

        $this->assertCount(1, $gateway->chargeRequests);
        $this->assertCount(1, $gateway->statusRequests);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('paid', $payment->refresh()->status);
        $this->assertSame('trx-reconciled-paid', $payment->gateway_transaction_id);
        $this->assertSame('paid', $bill->refresh()->status);
        $this->assertSame('paid', $order->refresh()->payment_status);
    }

    public function test_expired_lease_with_not_found_status_keeps_payment_pending_and_blocks_manual_and_new_charge(): void
    {
        $kasir = User::factory()->kasir()->create();
        $gateway = $this->fakeGateway();
        $gateway->chargeException = new GatewayAmbiguousException('Timeout.');
        $gateway->statusResponse = ['found' => false];
        $this->app->instance(PaymentGateway::class, $gateway);

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Status transaksi pembayaran online belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.');

        $payment = Payment::query()->sole();
        $this->assertSame('pending', $payment->status);

        $payment->update([
            'gateway_charge_token' => 'expired-charge-lease',
            'gateway_charge_lease_until' => now()->subMinute(),
        ]);

        $recoveryMessage = 'Status transaksi pembayaran online belum ditemukan di Midtrans dan belum dapat dipastikan. Silakan coba lagi beberapa saat lagi.';

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(503)
            ->assertJsonPath('message', $recoveryMessage);

        $payment->refresh();

        $this->assertCount(1, $gateway->chargeRequests);
        $this->assertCount(1, $gateway->statusRequests);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('pending', $payment->status);
        $this->assertSame('expired-charge-lease', $payment->gateway_charge_token);
        $this->assertTrue($payment->gateway_charge_lease_until->isPast());
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertSame('unpaid', $order->refresh()->payment_status);

        $this->actingAs($kasir)
            ->from(route('kasir.bills.show', $bill))
            ->post(route('kasir.bills.pay', $bill), [
                'payments' => [[
                    'method' => 'cash',
                    'amount' => $bill->total,
                    'tendered_amount' => $bill->total,
                ]],
            ])
            ->assertSessionHas('error', 'Masih ada transaksi pembayaran online yang menunggu penyelesaian.');

        $this->assertDatabaseCount('payments', 1);

        $this->postJson(route('bill.pay', ['token' => $bill->access_token]))
            ->assertStatus(503)
            ->assertJsonPath('message', $recoveryMessage);

        $this->assertCount(1, $gateway->chargeRequests);
        $this->assertCount(2, $gateway->statusRequests);
        $this->assertSame('pending', $payment->refresh()->status);

        $this->bindMidtransGateway();

        $this->postJson(
            route('webhooks.midtrans'),
            $this->signedPayload($payment->reference, (int) $bill->total, 'settlement')
        )->assertOk();

        $payment->refresh();

        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertNull($payment->gateway_charge_token);
        $this->assertNull($payment->gateway_charge_lease_until);
        $this->assertSame('paid', $bill->refresh()->status);
        $this->assertSame('paid', $order->refresh()->payment_status);
    }

    public function test_webhook_with_invalid_signature_is_rejected_without_changing_data(): void
    {
        $this->bindMidtransGateway();

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();
        $payment = $this->makeGatewayPayment($bill);

        $payload = $this->signedPayload($payment->reference, (int) $bill->total, 'settlement');
        $payload['signature_key'] = hash('sha512', 'invalid-signature');

        $this->postJson(route('webhooks.midtrans'), $payload)
            ->assertForbidden();

        $this->assertSame('pending', $payment->refresh()->status);
        $this->assertNull($payment->paid_at);
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertNull($bill->paid_at);
        $this->assertSame('unpaid', $order->refresh()->payment_status);
    }

    public function test_webhook_with_mismatched_amount_is_rejected_without_changing_data(): void
    {
        $this->bindMidtransGateway();

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();
        $payment = $this->makeGatewayPayment($bill);

        $payload = $this->signedPayload($payment->reference, (int) $bill->total - 1, 'settlement');

        $this->postJson(route('webhooks.midtrans'), $payload)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Nominal notifikasi tidak sesuai dengan pembayaran.');

        $this->assertSame('pending', $payment->refresh()->status);
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertSame('unpaid', $order->refresh()->payment_status);
    }

    public function test_successful_webhook_marks_payment_bill_and_related_orders_paid(): void
    {
        $this->bindMidtransGateway();

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();
        $payment = $this->makeGatewayPayment($bill);

        $payload = $this->signedPayload($payment->reference, (int) $bill->total, 'settlement');

        $this->postJson(route('webhooks.midtrans'), $payload)
            ->assertOk()
            ->assertJsonPath('message', 'Notifikasi pembayaran diproses.');

        $payment->refresh();
        $bill->refresh();
        $order->refresh();

        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertNull($payment->overpayment_detected_at);
        $this->assertSame('paid', $bill->status);
        $this->assertNotNull($bill->paid_at);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('ready', $order->status);
    }

    public function test_duplicate_successful_webhook_is_idempotent(): void
    {
        $this->bindMidtransGateway();

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();
        $payment = $this->makeGatewayPayment($bill);
        $payload = $this->signedPayload($payment->reference, (int) $bill->total, 'settlement');

        $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();

        $paidAt = $payment->refresh()->paid_at;
        $billPaidAt = $bill->refresh()->paid_at;

        $this->assertInstanceOf(Carbon::class, $paidAt);
        $this->assertInstanceOf(Carbon::class, $billPaidAt);

        $this->travel(5)->minutes();

        $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('paid', $payment->refresh()->status);
        $this->assertTrue($paidAt->equalTo($payment->paid_at));
        $this->assertNull($payment->overpayment_detected_at);
        $this->assertSame('paid', $bill->refresh()->status);
        $this->assertTrue($billPaidAt->equalTo($bill->paid_at));
        $this->assertSame('paid', $order->refresh()->payment_status);
    }

    public function test_late_successful_webhook_after_manual_payment_marks_gateway_paid_and_records_overpayment_idempotently(): void
    {
        $this->bindMidtransGateway();
        $kasir = User::factory()->kasir()->create();

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();
        $gatewayPayment = $this->makeGatewayPayment($bill);

        $this->postJson(
            route('webhooks.midtrans'),
            $this->signedPayload($gatewayPayment->reference, (int) $bill->total, 'expire', '202')
        )->assertOk();

        $this->assertSame('failed', $gatewayPayment->refresh()->status);

        $this->actingAs($kasir)
            ->post(route('kasir.bills.pay', $bill), [
                'payments' => [[
                    'method' => 'cash',
                    'amount' => $bill->total,
                    'tendered_amount' => $bill->total,
                ]],
            ])
            ->assertRedirect()
            ->assertSessionMissing('error');

        $manualPayment = Payment::query()
            ->where('bill_id', $bill->id)
            ->where('method', 'cash')
            ->sole();

        $bill->refresh();
        $order->refresh();
        $billPaidAt = $bill->paid_at;

        $this->assertSame('paid', $bill->status);
        $this->assertNotNull($billPaidAt);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('ready', $order->status);
        $this->assertSame('paid', $manualPayment->status);

        $settlementPayload = $this->signedPayload($gatewayPayment->reference, (int) $bill->total, 'settlement');

        $this->postJson(route('webhooks.midtrans'), $settlementPayload)
            ->assertOk()
            ->assertJsonPath('message', 'Notifikasi pembayaran diproses.');

        $gatewayPayment->refresh();
        $firstPaidAt = $gatewayPayment->paid_at;
        $firstOverpaymentAt = $gatewayPayment->overpayment_detected_at;

        $this->assertSame('paid', $gatewayPayment->status);
        $this->assertNotNull($firstPaidAt);
        $this->assertNotNull($firstOverpaymentAt);

        $this->travel(5)->minutes();

        $this->postJson(route('webhooks.midtrans'), $settlementPayload)
            ->assertOk()
            ->assertJsonPath('message', 'Notifikasi pembayaran diproses.');

        $gatewayPayment->refresh();
        $bill->refresh();
        $order->refresh();
        $manualPayment->refresh();

        $this->assertSame('paid', $gatewayPayment->status);
        $this->assertTrue($firstPaidAt->equalTo($gatewayPayment->paid_at));
        $this->assertTrue($firstOverpaymentAt->equalTo($gatewayPayment->overpayment_detected_at));
        $this->assertSame('paid', $manualPayment->status);
        $this->assertSame('paid', $bill->status);
        $this->assertTrue($billPaidAt->equalTo($bill->paid_at));
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('ready', $order->status);
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(
            (int) $bill->total * 2,
            (int) Payment::query()
                ->where('bill_id', $bill->id)
                ->where('status', 'paid')
                ->sum('amount')
        );
    }

    public function test_expired_webhook_marks_payment_failed_without_paying_bill(): void
    {
        $this->bindMidtransGateway();

        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();
        $payment = $this->makeGatewayPayment($bill);
        $payload = $this->signedPayload($payment->reference, (int) $bill->total, 'expire', '202');

        $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();

        $this->assertSame('failed', $payment->refresh()->status);
        $this->assertNull($payment->paid_at);
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertNull($bill->paid_at);
        $this->assertSame('unpaid', $order->refresh()->payment_status);
    }

    public function test_manual_payment_is_rejected_while_gateway_payment_is_pending(): void
    {
        $kasir = User::factory()->kasir()->create();
        $bill = $this->makeBill();
        $order = $bill->orders()->firstOrFail();
        $gatewayPayment = $this->makeGatewayPayment($bill, 'pending');

        $response = $this->actingAs($kasir)
            ->from(route('kasir.bills.show', $bill))
            ->post(route('kasir.bills.pay', $bill), [
                'payments' => [[
                    'method' => 'cash',
                    'amount' => $bill->total,
                    'tendered_amount' => $bill->total,
                ]],
            ]);

        $response->assertRedirect(route('kasir.bills.show', $bill));
        $response->assertSessionHas('error', 'Masih ada transaksi pembayaran online yang menunggu penyelesaian.');

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('pending', $gatewayPayment->refresh()->status);
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertNull($bill->paid_at);
        $this->assertSame('unpaid', $order->refresh()->payment_status);
    }

    public function test_manual_payment_is_allowed_after_gateway_payment_failed_or_expired(): void
    {
        $kasir = User::factory()->kasir()->create();

        foreach (['failed', 'expired'] as $gatewayStatus) {
            $bill = $this->makeBill();
            $order = $bill->orders()->firstOrFail();
            $gatewayPayment = $this->makeGatewayPayment($bill, $gatewayStatus);

            $response = $this->actingAs($kasir)
                ->post(route('kasir.bills.pay', $bill), [
                    'payments' => [[
                        'method' => 'cash',
                        'amount' => $bill->total,
                        'tendered_amount' => $bill->total,
                    ]],
                ]);

            $response->assertRedirect();
            $response->assertSessionMissing('error');

            $manualPayment = Payment::query()
                ->where('bill_id', $bill->id)
                ->where('method', 'cash')
                ->sole();

            $this->assertSame($gatewayStatus, $gatewayPayment->refresh()->status);
            $this->assertSame('paid', $manualPayment->status);
            $this->assertSame('paid', $bill->refresh()->status);
            $this->assertSame('paid', $order->refresh()->payment_status);
        }
    }

    public function test_manual_payment_is_blocked_after_ambiguous_failure_and_allowed_after_definitive_failure(): void
    {
        $kasir = User::factory()->kasir()->create();
        $gateway = $this->fakeGateway();
        $gateway->chargeException = new GatewayAmbiguousException('Timeout.');
        $this->app->instance(PaymentGateway::class, $gateway);

        $ambiguousBill = $this->makeBill();
        $ambiguousOrder = $ambiguousBill->orders()->firstOrFail();

        $this->postJson(route('bill.pay', ['token' => $ambiguousBill->access_token]))
            ->assertStatus(503);

        $this->actingAs($kasir)
            ->from(route('kasir.bills.show', $ambiguousBill))
            ->post(route('kasir.bills.pay', $ambiguousBill), [
                'payments' => [[
                    'method' => 'cash',
                    'amount' => $ambiguousBill->total,
                    'tendered_amount' => $ambiguousBill->total,
                ]],
            ])
            ->assertSessionHas('error', 'Masih ada transaksi pembayaran online yang menunggu penyelesaian.');

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('pending', Payment::query()->sole()->status);
        $this->assertSame('requested', $ambiguousBill->refresh()->status);
        $this->assertSame('unpaid', $ambiguousOrder->refresh()->payment_status);

        $gateway->chargeException = new GatewayDefinitiveException('Rejected.');
        $definitiveBill = $this->makeBill();
        $definitiveOrder = $definitiveBill->orders()->firstOrFail();

        $this->postJson(route('bill.pay', ['token' => $definitiveBill->access_token]))
            ->assertStatus(502);

        $definitivePayment = Payment::query()
            ->where('bill_id', $definitiveBill->id)
            ->sole();
        $this->assertSame('failed', $definitivePayment->status);

        $this->actingAs($kasir)
            ->post(route('kasir.bills.pay', $definitiveBill), [
                'payments' => [[
                    'method' => 'cash',
                    'amount' => $definitiveBill->total,
                    'tendered_amount' => $definitiveBill->total,
                ]],
            ])
            ->assertSessionMissing('error');

        $manualPayment = Payment::query()
            ->where('bill_id', $definitiveBill->id)
            ->where('method', 'cash')
            ->sole();

        $this->assertSame('paid', $manualPayment->status);
        $this->assertSame('paid', $definitiveBill->refresh()->status);
        $this->assertSame('paid', $definitiveOrder->refresh()->payment_status);
    }

    private function bindMidtransGateway(): void
    {
        $this->app->instance(PaymentGateway::class, new MidtransGateway(self::SERVER_KEY));
    }

    /**
     * @return array{
     *     serverKey: mixed,
     *     clientKey: mixed,
     *     isProduction: mixed,
     *     isSanitized: mixed,
     *     is3ds: mixed,
     *     paymentIdempotencyKey: mixed,
     *     curlOptions: mixed,
     *     appendNotifUrl: mixed,
     *     overrideNotifUrl: mixed
     * }
     */
    private function snapshotStaticMidtransConfig(): array
    {
        return [
            'serverKey' => Config::$serverKey,
            'clientKey' => Config::$clientKey,
            'isProduction' => Config::$isProduction,
            'isSanitized' => Config::$isSanitized,
            'is3ds' => Config::$is3ds,
            'paymentIdempotencyKey' => Config::$paymentIdempotencyKey,
            'curlOptions' => Config::$curlOptions,
            'appendNotifUrl' => Config::$appendNotifUrl,
            'overrideNotifUrl' => Config::$overrideNotifUrl,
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
     *     curlOptions: mixed,
     *     appendNotifUrl: mixed,
     *     overrideNotifUrl: mixed
     * }  $snapshot
     */
    private function restoreStaticMidtransConfig(array $snapshot): void
    {
        Config::$serverKey = $snapshot['serverKey'];
        Config::$clientKey = $snapshot['clientKey'];
        Config::$isProduction = $snapshot['isProduction'];
        Config::$isSanitized = $snapshot['isSanitized'];
        Config::$is3ds = $snapshot['is3ds'];
        Config::$paymentIdempotencyKey = $snapshot['paymentIdempotencyKey'];
        Config::$curlOptions = $snapshot['curlOptions'];
        Config::$appendNotifUrl = $snapshot['appendNotifUrl'];
        Config::$overrideNotifUrl = $snapshot['overrideNotifUrl'];
    }

    private function fakeGateway(): object
    {
        return new class implements PaymentGateway
        {
            /**
             * @var array<int, array{orderId: string, amount: int}>
             */
            public array $chargeRequests = [];

            /**
             * @var array<int, string>
             */
            public array $fetchRequests = [];

            /**
             * @var array<int, string>
             */
            public array $statusRequests = [];

            public string $transactionId = 'trx-core-test-001';

            public ?string $qrUrl = 'https://api.sandbox.midtrans.com/v2/qris/trx-core-test-001/qr-code';

            public string $qrImage;

            public ?\Throwable $chargeException = null;

            public ?\Throwable $fetchException = null;

            public ?\Throwable $statusException = null;

            /**
             * @var array<string, mixed>|null
             */
            public ?array $statusResponse = null;

            public ?\Closure $onCharge = null;

            public function __construct()
            {
                $this->qrImage = 'data:image/png;base64,'.base64_encode("\x89PNG\r\n\x1a\n".'test-png-body');
            }

            public function createPayment(string $orderId, int $amount): array
            {
                $this->chargeRequests[] = [
                    'orderId' => $orderId,
                    'amount' => $amount,
                ];

                if ($this->chargeException !== null) {
                    throw $this->chargeException;
                }

                if ($this->onCharge !== null) {
                    ($this->onCharge)($orderId, $amount);
                }

                return [
                    'transaction_id' => $this->transactionId,
                    'qr_url' => $this->qrUrl,
                    'payment_url' => null,
                ];
            }

            public function fetchQrImage(string $qrUrl): string
            {
                $this->fetchRequests[] = $qrUrl;

                if ($this->fetchException !== null) {
                    throw $this->fetchException;
                }

                return $this->qrImage;
            }

            public function getTransactionStatus(string $orderId): array
            {
                $this->statusRequests[] = $orderId;

                if ($this->statusException !== null) {
                    throw $this->statusException;
                }

                if ($this->statusResponse !== null) {
                    return array_merge([
                        'order_id' => $orderId,
                        'qr_url' => null,
                    ], $this->statusResponse);
                }

                return [
                    'found' => true,
                    'order_id' => $orderId,
                    'transaction_id' => $this->transactionId,
                    'transaction_status' => 'pending',
                    'status_code' => '200',
                    'gross_amount' => '28750.00',
                    'fraud_status' => 'accept',
                    'qr_url' => null,
                ];
            }

            public function verifySignature(array $notification): bool
            {
                return false;
            }
        };
    }

    private function makeBill(array $billAttributes = [], array $orderAttributes = []): Bill
    {
        $table = RestaurantTable::factory()->create(['status' => 'occupied']);
        $session = TableSession::query()->create([
            'restaurant_table_id' => $table->id,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $order = Order::query()->create(array_merge([
            'number' => 'ORD-'.Str::upper(Str::random(10)),
            'table_id' => $table->id,
            'table_session_id' => $session->id,
            'customer_name' => 'Tamu Meja',
            'status' => 'ready',
            'payment_status' => 'unpaid',
            'subtotal' => 25000,
            'tax' => 2500,
            'service' => 1250,
            'total' => 28750,
            'access_token' => (string) Str::uuid(),
        ], $orderAttributes));

        $bill = Bill::query()->create(array_merge([
            'table_session_id' => $session->id,
            'access_token' => (string) Str::uuid(),
            'status' => 'requested',
            'subtotal' => 25000,
            'tax_rate' => 0.10,
            'service_rate' => 0.05,
            'tax' => 2500,
            'service' => 1250,
            'total' => 28750,
            'requested_at' => now(),
        ], $billAttributes));

        $bill->orders()->attach($order->id, ['subtotal' => $order->subtotal]);

        return $bill;
    }

    private function makeGatewayPayment(Bill $bill, string $status = 'pending'): Payment
    {
        return Payment::query()->create([
            'order_id' => null,
            'bill_id' => $bill->id,
            'method' => 'gateway',
            'amount' => (int) $bill->total,
            'tendered_amount' => null,
            'change_amount' => null,
            'status' => $status,
            'reference' => 'BILL-'.$bill->id.'-TEST',
            'gateway_transaction_id' => null,
            'gateway_qr_url' => null,
            'received_by' => null,
            'paid_at' => null,
        ]);
    }

    private function signedPayload(
        string $orderId,
        int $amount,
        string $transactionStatus,
        string $statusCode = '200'
    ): array {
        $grossAmount = number_format($amount, 2, '.', '');
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.self::SERVER_KEY);

        return [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => $transactionStatus,
            'transaction_id' => 'trx-midtrans-test',
            'signature_key' => $signature,
        ];
    }
}
