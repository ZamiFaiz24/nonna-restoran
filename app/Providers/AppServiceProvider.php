<?php

namespace App\Providers;

use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Services\MidtransGateway;
use App\Services\PaymentGateway;
use App\Services\TableSessionService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, fn (): PaymentGateway => new MidtransGateway);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.base', function ($view): void {
            $publicCartActive = false;
            $publicCartCount = 0;
            $tableId = session('table_id');

            if ($tableId !== null) {
                $closedSessionId = session('cart_session_id');
                $closedSession = $closedSessionId !== null
                    ? TableSession::query()->find($closedSessionId)
                    : null;

                if ($closedSession !== null && $closedSession->closed_at !== null) {
                    session()->forget(['table_id', 'cart.' . $tableId, 'cart_session_id']);
                } else {
                    $table = RestaurantTable::query()->find($tableId);
                    $tableSession = $table !== null
                        ? app(TableSessionService::class)->activeForTable($table)
                        : null;

                    if ($table !== null
                        && $tableSession !== null
                        && $tableSession->isOpen()
                        && session('cart_session_id') !== $tableSession->id) {
                        session()->forget('cart.' . $tableId);
                        session()->put('cart_session_id', $tableSession->id);
                    }

                    if ($table !== null) {
                        $publicCartActive = true;
                        $publicCartCount = count(session('cart.' . $tableId, []));
                    }
                }
            }

            $view->with([
                'publicCartActive' => $publicCartActive,
                'publicCartCount' => $publicCartCount,
            ]);
        });
    }
}
