<?php

namespace Tests\Unit;

use App\Services\MidtransGateway;
use PHPUnit\Framework\TestCase;

class MidtransGatewayTest extends TestCase
{
    private const SERVER_KEY = 'test-midtrans-server-key';

    private MidtransGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gateway = new MidtransGateway(self::SERVER_KEY);
    }

    public function test_verify_signature_returns_true_for_valid_signature(): void
    {
        $orderId = 'ORD-261212-001';
        $statusCode = '200';
        $grossAmount = '115000';
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.self::SERVER_KEY);

        $notification = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
        ];

        $this->assertTrue($this->gateway->verifySignature($notification));
    }

    public function test_verify_signature_returns_false_for_invalid_signature(): void
    {
        $orderId = 'ORD-261212-001';
        $statusCode = '200';
        $grossAmount = '115000';

        $notification = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $orderId.$statusCode.$grossAmount.'wrong-server-key'),
        ];

        $this->assertFalse($this->gateway->verifySignature($notification));
    }

    public function test_verify_signature_rejects_sha256_signature(): void
    {
        $orderId = 'ORD-261212-001';
        $statusCode = '200';
        $grossAmount = '115000';

        $notification = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha256', $orderId.$statusCode.$grossAmount.self::SERVER_KEY),
        ];

        $this->assertFalse($this->gateway->verifySignature($notification));
    }

    public function test_verify_signature_returns_false_for_empty_or_incomplete_notification(): void
    {
        $this->assertFalse($this->gateway->verifySignature([]));

        $this->assertFalse($this->gateway->verifySignature([
            'order_id' => 'ORD-261212-001',
            'status_code' => '200',
            'gross_amount' => '115000',
        ]));

        $this->assertFalse($this->gateway->verifySignature([
            'order_id' => 'ORD-261212-001',
            'status_code' => '200',
            'signature_key' => str_repeat('a', 128),
        ]));

        $this->assertFalse($this->gateway->verifySignature([
            'order_id' => 'ORD-261212-001',
            'status_code' => '200',
            'gross_amount' => '115000',
            'signature_key' => '',
        ]));
    }
}
