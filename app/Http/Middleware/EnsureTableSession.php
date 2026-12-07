<?php

namespace App\Http\Middleware;

use App\Models\RestaurantTable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureTableSession
{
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

        View::share('currentTable', $table);

        return $next($request);
    }
}
