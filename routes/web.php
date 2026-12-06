<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\EnsureAdminRole;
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
    return view('pages.home', [
        'featured' => collect(config('menu.items'))->where('featured', true)->values(),
        'quotes' => collect(config('testimonials.quotes'))->take(3),
    ]);
})->name('home');

Route::get('/about', fn () => view('pages.about', [
    'team' => config('team.members'),
]))->name('about');

Route::view('/service', 'pages.service')->name('service');

Route::get('/menu', function () {
    return view('pages.menu', [
        'categories' => config('menu.categories'),
        'items' => collect(config('menu.items')),
    ]);
})->name('menu');

Route::get('/menu/{slug}', function (string $slug) {
    $items = collect(config('menu.items'));
    $item = $items->firstWhere('slug', $slug);

    abort_unless($item, 404);

    return view('pages.menu-show', [
        'item' => $item,
        'category' => config('menu.categories.'.$item['category']),
        'related' => $items
            ->where('slug', '!=', $slug)
            ->sortByDesc(fn (array $other) => $other['category'] === $item['category'])
            ->take(3)
            ->values(),
    ]);
})->name('menu.show');

Route::get('/cart', fn () => view('pages.cart', ['order' => DemoOrder::get()]))->name('cart');
Route::get('/checkout', fn () => view('pages.checkout', ['order' => DemoOrder::get()]))->name('checkout');
Route::get('/status', fn () => view('pages.status', ['order' => DemoOrder::get()]))->name('status');
Route::view('/booking', 'pages.booking')->name('booking');
Route::view('/contact', 'pages.contact')->name('contact');

Route::get('/team', fn () => view('pages.team', [
    'team' => config('team.members'),
]))->name('team');

Route::get('/testimonial', fn () => view('pages.testimonial', [
    'quotes' => config('testimonials.quotes'),
]))->name('testimonial');

Route::view('/login', 'auth.login')->name('login');
Route::redirect('/register', '/login')->name('register');

Route::post('/logout', function (Request $request) {
    auth()->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

if (app()->environment('local')) {
    Route::view('/styleguide', 'styleguide.index')->name('styleguide');
}

Route::prefix('admin')
    ->middleware(['web', 'auth', EnsureAdminRole::class])
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('menus', MenuController::class)->except(['show']);
        Route::resource('tables', TableController::class)->except(['show']);
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('settings', SettingController::class)->except(['show', 'create']);
    });
