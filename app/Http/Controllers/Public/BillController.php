<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\GatewayRecoveryException;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Order;
use App\Services\BillService;
use App\Services\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class BillController extends Controller
{
    /**
     * Minta tagihan untuk sesi meja dari halaman status order.
     */
    public function request(Request $request, string $number, BillService $bills): RedirectResponse
    {
        $order = Order::query()
            ->where('number', $number)
            ->firstOrFail();

        $tableId = (int) $request->session()->get('table_id');

        if ($tableId === 0 || (int) $order->table_id !== $tableId) {
            abort(403);
        }

        $tableSession = $order->tableSession()->first();

        if ($tableSession === null) {
            return back()->with('error', 'Pesanan lama ini tidak memiliki sesi meja.');
        }

        try {
            $bill = $bills->request($tableSession);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('bill.show', ['token' => $bill->access_token])
            ->with('success', 'Tagihan meja berhasil diminta.');
    }

    /**
     * Tampilkan tagihan meja berdasarkan token publik.
     */
    public function show(string $token): View
    {
        $bill = Bill::query()
            ->with([
                'tableSession.table',
                'orders.items',
                'payments.receivedBy',
            ])
            ->where('access_token', $token)
            ->firstOrFail();

        return view('pages.bill', [
            'bill' => $bill,
            'session' => $bill->tableSession,
            'orders' => $bill->orders,
            'payments' => $bill->payments,
        ]);
    }

    /**
     * Status ringkas untuk polling halaman tagihan.
     */
    public function status(string $token): JsonResponse
    {
        $bill = Bill::query()
            ->with(['tableSession', 'orders', 'payments'])
            ->where('access_token', $token)
            ->firstOrFail();

        return response()->json([
            'bill_status' => $bill->status,
            'session_status' => $bill->tableSession?->status,
            'orders_count' => $bill->orders->count(),
            'total' => (int) $bill->total,
            'paid_total' => (int) $bill->payments->where('status', 'paid')->sum('amount'),
        ]);
    }

    /**
     * Mulai pembayaran online untuk seluruh tagihan meja.
     */
    public function pay(string $token, BillService $bills, PaymentGateway $gateway): JsonResponse
    {
        $bill = Bill::query()
            ->where('access_token', $token)
            ->firstOrFail();

        try {
            $result = $bills->startGatewayPayment($bill, $gateway);
        } catch (GatewayRecoveryException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Gagal membuat transaksi pembayaran online.',
            ], 502);
        }

        return response()->json([
            'transaction_id' => $result['transaction_id'],
            'qr_image' => $result['qr_image'],
            'payment_url' => $result['payment_url'],
        ]);
    }
}
