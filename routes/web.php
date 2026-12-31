<?php

use App\Http\Controllers\Admin\BookingMonitoringController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\OrderMonitoringController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Kasir\BillController as KasirBillController;
use App\Http\Controllers\Kasir\BookingController as KasirBookingController;
use App\Http\Controllers\Kasir\OrderController;
use App\Http\Controllers\Kasir\PaymentController;
use App\Http\Controllers\Kitchen\HistoryController as KitchenHistoryController;
use App\Http\Controllers\Kitchen\OrderController as KitchenOrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\BillController as PublicBillController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\BookingStatusController;
use App\Http\Controllers\Public\CartController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\MidtransWebhookController;
use App\Http\Controllers\Public\OrderStatusController;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureKasirRole;
use App\Http\Middleware\EnsureKitchenRole;
use App\Http\Middleware\EnsureTableSession;
use App\Models\Category;
use App\Models\Menu;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Support\DemoOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Static restaurant pages. The menu is served from config/menu.php so it can
| be swapped for database records later without touching the views.
|
*/

Route::get('/', function () {
    $featured = Menu::query()
        ->with('category')
        ->where('is_available', true)
        ->where('is_featured', true)
        ->latest()
        ->take(4)
        ->get();

    return view('pages.home', [
        'featured' => $featured,
        'quotes' => collect(config('testimonials.quotes'))->take(3),
    ]);
})->name('home');

Route::get('/about', fn () => view('pages.about', [
    'team' => config('team.members'),
]))->name('about');

Route::view('/service', 'pages.service')->name('service');

Route::get('/menu', function (Request $request) {
    $categories = Category::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->get();

    $allItems = Menu::query()
        ->where('is_available', true)
        ->with('category')
        ->orderBy('sort_order')
        ->get();

    $activeCategory = $request->query('category');
    $activeCategory = is_string($activeCategory) ? $activeCategory : null;

    $categoryCounts = $allItems->countBy(
        fn (Menu $menu) => $menu->category?->slug
    );

    $items = $activeCategory === null
        ? $allItems
        : $allItems
            ->filter(fn (Menu $menu) => $menu->category?->slug === $activeCategory)
            ->values();

    return view('pages.menu', [
        'categories' => $categories,
        'items' => $items,
        'activeCategory' => $activeCategory,
        'categoryCounts' => $categoryCounts,
    ]);
})->name('menu');

Route::get('/menu/{slug}', function (string $slug) {
    $item = Menu::query()
        ->with('category')
        ->where('slug', $slug)
        ->where('is_available', true)
        ->firstOrFail();

    $related = Menu::query()
        ->with('category')
        ->where('category_id', $item->category_id)
        ->where('slug', '!=', $slug)
        ->where('is_available', true)
        ->orderBy('sort_order')
        ->take(3)
        ->get();

    return view('pages.menu-show', [
        'item' => $item,
        'category' => $item->category,
        'related' => $related,
    ]);
})->name('menu.show');

Route::get('/t/{token}', function (string $token) {
    $table = RestaurantTable::query()
        ->where('qr_token', $token)
        ->firstOrFail();

    $tableSession = TableSession::query()
        ->where('restaurant_table_id', $table->id)
        ->whereNull('closed_at')
        ->with('bill')
        ->first();

    $previousTableId = session('table_id');

    if ($previousTableId !== null && (int) $previousTableId !== (int) $table->id) {
        session()->forget('cart.' . $previousTableId);
        session()->forget('cart_session_id');
    }

    session(['table_id' => $table->id]);

    if ($tableSession?->bill !== null) {
        return redirect()
            ->route('bill.show', ['token' => $tableSession->bill->access_token]);
    }

    return redirect()
        ->route('menu')
        ->with('success', 'Sesi Meja '.$table->number.' aktif');
})->whereUuid('token')->name('table.enter');

Route::get('/cart', [CartController::class, 'index'])
    ->middleware(EnsureTableSession::class)
    ->name('cart');

Route::post('/cart/add/{menu}', [CartController::class, 'add'])
    ->middleware(EnsureTableSession::class)
    ->name('cart.add');

Route::patch('/cart/update/{menu}', [CartController::class, 'update'])
    ->middleware(EnsureTableSession::class)
    ->name('cart.update');

Route::delete('/cart/remove/{menu}', [CartController::class, 'remove'])
    ->middleware(EnsureTableSession::class)
    ->name('cart.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])
    ->middleware(EnsureTableSession::class)
    ->name('checkout');

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware([EnsureTableSession::class, 'throttle:10,1'])
    ->name('checkout.store');

Route::get('/order/{number}', [OrderStatusController::class, 'show'])->name('order.show');

Route::get('/order/{number}/status', [OrderStatusController::class, 'status'])->name('order.status');

Route::post('/order/{number}/bill', [PublicBillController::class, 'request'])
    ->middleware('throttle:10,1')
    ->name('order.bill');

Route::get('/bill/{token}', [PublicBillController::class, 'show'])->name('bill.show');

Route::get('/bill/{token}/status', [PublicBillController::class, 'status'])->name('bill.status');

Route::post('/bill/{token}/pay', [PublicBillController::class, 'pay'])
    ->middleware('throttle:10,1')
    ->name('bill.pay');

Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])
    ->name('webhooks.midtrans');

Route::get('/status', fn () => view('pages.status', ['order' => DemoOrder::get()]))->name('status');
Route::get('/booking', [BookingController::class, 'create'])->name('booking');
Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
Route::get('/booking/{code}', [BookingStatusController::class, 'show'])->name('booking.show');
Route::view('/contact', 'pages.contact')->name('contact');

Route::get('/team', fn () => view('pages.team', [
    'team' => config('team.members'),
]))->name('team');

Route::get('/testimonial', fn () => view('pages.testimonial', [
    'quotes' => config('testimonials.quotes'),
]))->name('testimonial');

Route::redirect('/register', '/login')->name('register');

if (app()->environment('local')) {
    Route::view('/styleguide', 'styleguide.index')->name('styleguide');
}

Route::prefix('admin')
    ->middleware(['web', 'auth', EnsureAdminRole::class])
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('orders', [OrderMonitoringController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderMonitoringController::class, 'show'])->name('orders.show');
        Route::get('bookings', [BookingMonitoringController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{booking}', [BookingMonitoringController::class, 'show'])->name('bookings.show');

        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('menus', MenuController::class)->except(['show']);
        Route::resource('tables', TableController::class)->except(['show']);
        Route::get('tables/{table}/qr', [TableController::class, 'qrDownload'])->name('tables.qr');
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('settings', SettingController::class)->except(['show', 'create']);
    });

Route::prefix('kasir')
    ->middleware(['web', 'auth', EnsureKasirRole::class])
    ->name('kasir.')
    ->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('tagihan', [KasirBillController::class, 'index'])->name('bills.index');
        Route::get('tagihan/{bill}', [KasirBillController::class, 'show'])->name('bills.show');
        Route::post('tagihan/{bill}/pay', [KasirBillController::class, 'pay'])->name('bills.pay');
        Route::post('tagihan/{bill}/close', [KasirBillController::class, 'close'])->name('bills.close');
        Route::get('pembayaran', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/order/{order}/confirm', [OrderController::class, 'confirm'])->name('order.confirm');
        Route::post('/order/{order}/pay', [OrderController::class, 'pay'])->name('order.pay');
        Route::post('/order/{order}/cancel', [OrderController::class, 'cancel'])->name('order.cancel');
        Route::post('/order/{order}/complete', [OrderController::class, 'complete'])->name('order.complete');
    });

Route::prefix('kasir/booking')
    ->middleware(['web', 'auth', EnsureKasirRole::class])
    ->name('kasir.booking.')
    ->group(function () {
        Route::get('/', [KasirBookingController::class, 'index'])->name('index');
        Route::post('/{booking}/approve', [KasirBookingController::class, 'approve'])->name('approve');
        Route::post('/{booking}/reject', [KasirBookingController::class, 'reject'])->name('reject');
    });

Route::prefix('kitchen')
    ->middleware(['web', 'auth', EnsureKitchenRole::class])
    ->name('kitchen.')
    ->group(function () {
        Route::get('/', [KitchenOrderController::class, 'index'])->name('index');
        Route::get('riwayat', [KitchenHistoryController::class, 'index'])->name('history.index');
        Route::post('/order/{order}/start', [KitchenOrderController::class, 'start'])->name('order.start');
        Route::post('/order/{order}/item-ready/{item}', [KitchenOrderController::class, 'markItemReady'])->name('order.item-ready');
        Route::post('/order/{order}/ready', [KitchenOrderController::class, 'markOrderReady'])->name('order.ready');
    });

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function (Request $request) {
        return match ($request->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'kasir' => redirect()->route('kasir.index'),
            'kitchen' => redirect()->route('kitchen.index'),
            default => redirect()->route('home'),
        };
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
