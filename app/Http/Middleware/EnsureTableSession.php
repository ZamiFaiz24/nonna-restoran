<?php

namespace App\Http\Middleware;

use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Services\TableSessionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureTableSession
{
    public function __construct(private readonly TableSessionService $tableSessions) {}

    /**
     * Ensure the customer has an active table session before ordering.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tableId = $request->session()->get('table_id');

        if ($tableId === null) {
            return redirect()
                ->route('menu')
                ->with('error', 'Scan QR di meja untuk memesan');
        }

        $table = RestaurantTable::query()->find($tableId);

        if ($table === null) {
            $request->session()->forget('table_id');

            return redirect()
                ->route('menu')
                ->with('error', 'Scan QR di meja untuk memesan');
        }

        $closedSessionId = $request->session()->get('cart_session_id');

        if ($closedSessionId !== null) {
            $closedSession = TableSession::query()->find($closedSessionId);

            if ($closedSession !== null && $closedSession->closed_at !== null) {
                $request->session()->forget(['table_id', 'cart.' . $tableId, 'cart_session_id']);

                return redirect()
                    ->route('menu')
                    ->with('error', 'Meja sudah ditutup. Scan QR meja untuk memesan lagi.');
            }
        }

        $tableSession = $this->tableSessions->activeForTable($table);

        if ($tableSession !== null
            && $tableSession->isOpen()
            && $request->session()->get('cart_session_id') !== $tableSession->id) {
            $request->session()->forget('cart.' . $tableId);
            $request->session()->put('cart_session_id', $tableSession->id);
        }

        $bill = $tableSession?->bill;

        if ($bill !== null && in_array($bill->status, ['requested', 'paid'], true)) {
            return redirect()
                ->route('bill.show', ['token' => $bill->access_token])
                ->with('error', 'Tagihan meja sudah diminta. Pesanan baru tidak dapat ditambahkan.');
        }

        View::share('currentTable', $table);
        View::share('currentTableSession', $tableSession);
        View::share('currentBill', $bill);

        return $next($request);
    }
}
