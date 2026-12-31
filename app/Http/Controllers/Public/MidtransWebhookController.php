<?php

namespace App\Http\Controllers\Public;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\BillService;
use App\Services\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request, PaymentGateway $gateway, BillService $bills): JsonResponse
    {
        $payload = $request->all();

        if (! $gateway->verifySignature($payload)) {
            return response()->json([
                'message' => 'Signature notifikasi tidak valid.',
            ], 403);
        }

        $orderId = $payload['order_id'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;

        if (
            ! is_scalar($orderId)
            || (string) $orderId === ''
            || ! is_string($transactionStatus)
            || $transactionStatus === ''
            || ! is_scalar($grossAmount)
            || ! is_numeric((string) $grossAmount)
        ) {
            return response()->json([
                'message' => 'Payload notifikasi tidak lengkap.',
            ], 422);
        }

        $payment = Payment::query()
            ->where('reference', (string) $orderId)
            ->where('method', PaymentMethod::Gateway->value)
            ->whereNotNull('bill_id')
            ->first();

        if ($payment === null) {
            return response()->json([
                'message' => 'Pembayaran tidak ditemukan.',
            ], 404);
        }

        try {
            $bills->applyGatewayNotification($payment, $payload);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Notifikasi pembayaran diproses.',
        ]);
    }
}
