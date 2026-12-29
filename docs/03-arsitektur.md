# Arsitektur Teknis

| Field | Nilai |
| --- | --- |
| Versi | 0.1 (Draft) |
| Status | Review |
| Referensi | [01-prd.md](01-prd.md), [02-sitemap-flow.md](02-sitemap-flow.md) |

## 1. Stack

| Lapisan | Teknologi | Keterangan |
| --- | --- | --- |
| Bahasa | PHP 8.2+ | Sudah terpasang (8.2.12) |
| Framework | Laravel 12.74 | Sudah terpasang |
| Database | PostgreSQL 16 | Database dev `restoran`, test `restoran_test`; `pdo_pgsql` aktif |
| Frontend publik | Blade + Bootstrap 5.3 via Vite 6 | Tanpa Tailwind di halaman publik |
| Back-office | Blade + Bootstrap 5.3 + controller manual | Panel admin & kasir dibangun sendiri |
| Kitchen display | Blade + JavaScript polling (fetch 5 detik) | Full-screen antrean |
| QR | `endroid/qr-code` | Generate SVG/PNG server-side |
| Gambar | Upload manual via controller + `storage:link` | Resize/konversi WebP via service |
| Test | PHPUnit 11 + Laravel Test | Feature test per alur |

## 2. Modul

| Modul | Tanggung jawab | Lokasi utama |
| --- | --- | --- |
| **Catalog** | Kategori, menu, harga, ketersediaan, gambar | `app/Models/{Category,Menu}`, `app/Http/Controllers/Admin` |
| **TableSession** | Meja, token QR, sesi tamu | `app/Models/RestaurantTable`, middleware, controller |
| **Ordering** | Cart, checkout, perhitungan biaya, nomor pesanan | `app/Services/{CartService,OrderService,OrderCalculator}`, controller publik |
| **Payment** | Pencatatan pembayaran (offline, siap gateway) | `app/Models/Payment`, aksi di controller kasir |
| **Kitchen** | Antrean & status item | `app/Http/Controllers/Kitchen/KitchenBoardController`, `app/Models/OrderItem` |
| **Booking** | Permintaan & approval booking | `app/Models/Booking`, controller publik, controller admin/kasir |
| **Staff** | User, role, akses panel | `app/Models/User`, `app/Enums/UserRole`, middleware `role`, policies |
| **Shared** | Enum, helper Rupiah, layout, komponen Blade | `app/Enums`, `app/Support`, `resources/views/components` |

## 3. Struktur Direktori (target)

```
app/
├── Enums/
│   ├── UserRole.php            # admin, kasir, kitchen
│   ├── OrderStatus.php         # pending..completed, cancelled
│   ├── PaymentStatus.php       # unpaid, paid, refunded
│   ├── PaymentMethod.php       # cash, card, qris, gateway
│   ├── BookingStatus.php       # pending, confirmed, cancelled, completed, no_show
│   └── ItemStatus.php          # pending, ready
├── Http/
│   ├── Controllers/
│   │   ├── Admin/              # Dashboard, Category, Menu, Table, User, Setting
│   │   ├── Kasir/              # Order, Payment, Booking, TableSession
│   │   ├── Kitchen/            # KitchenBoardController (antrean + aksi)
│   │   └── Public/             # HomeController, MenuController, CartController,
│   │                           # CheckoutController, OrderStatusController,
│   │                           # BookingController, TableController
│   ├── Middleware/EnsureTableSession.php
│   ├── Middleware/EnsureUserRole.php
│   └── Requests/               # StoreOrderRequest, StoreBookingRequest
├── Models/                     # Category, Menu, RestaurantTable, Order, OrderItem,
│                               # Payment, Booking, User, Setting
├── Policies/                   # OrderPolicy, BookingPolicy, MenuPolicy
├── Services/
│   ├── CartService.php
│   ├── OrderCalculator.php
│   ├── OrderNumberGenerator.php
│   └── QrCodeService.php
└── Support/Money.php           # format Rupiah

resources/views/
├── layouts/app.blade.php       # layout publik (redesign)
├── components/                 # x-menu-card, x-qty-stepper, x-bottom-nav, x-empty-state
├── pages/                      # home, menu, cart, checkout, order-status, booking, ...
├── admin/                      # layout + halaman panel admin (dashboard, CRUD)
├── kasir/                      # halaman panel kasir
└── kitchen/board.blade.php     # papan antrean kitchen
```

## 4. Panel & Otorisasi

| Panel | Path | Role | Isi |
| --- | --- | --- | --- |
| Admin | `/admin` | `admin` | Master data, user, pengaturan, dashboard, laporan ringkas |
| Kasir | `/kasir` | `kasir`, `admin` | Pesanan, pembayaran, booking, status meja |
| Kitchen | `/kitchen` | `kitchen`, `admin` | Antrean (halaman Blade + polling 5 detik) |

Implementasi:
- Panel dibangun **manual** dengan Blade + Bootstrap + controller.
- Satu guard `web`, satu tabel `users`, kolom `role` (enum string).
- Setiap panel adalah route group dengan prefix, `name`, dan middleware `['auth', 'role:...']`:

```php
// routes/web.php
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('menus', MenuController::class);
    // ...
});
```

- Middleware `EnsureUserRole` memeriksa `$user->role` terhadap daftar role yang diizinkan:

```php
public function handle(Request $request, Closure $next, string ...$roles): Response
{
    $user = $request->user();

    abort_unless($user !== null && in_array($user->role, $roles, true), 403);

    return $next($request);
}
```

- Helper di `User` (`isAdmin()`, `isKasir()`, `isKitchen()`, `isActive()`) dipakai untuk cek role di controller dan view.
- Customer **tidak** punya akun. Tidak ada `register` publik; login staf memakai halaman `/login` biasa.

## 5. Sesi Meja (Table Session)

- QR berisi `/t/{token}`; `token` = UUID di kolom `restaurant_tables.qr_token`.
- `TableController@enter` memvalidasi token, menyimpan `session(['table_id' => $table->id])`, redirect `/menu`.
- Middleware `EnsureTableSession`:
  - Jika tidak ada `table_id` di session → redirect `/menu` + flash "Scan QR di meja untuk memesan".
  - Share `$currentTable` ke view (via `View::share` atau `view()->share`).
- Sesi berakhir saat kasir menyelesaikan/membatalkan semua pesanan meja, atau logout manual (tombol "Akhiri sesi").
- Cart disimpan di session key `cart.{table_id}` agar tidak tercampur antar meja.

## 6. Uang & Perhitungan

- **Semua nominal integer rupiah** (`unsignedInteger`/`unsignedBigInteger`), tanpa float.
- `OrderCalculator`:

```php
$subtotal = sum(unit_price * qty);
$tax      = (int) round($subtotal * 0.10);
$service  = (int) round($subtotal * 0.05);
$total    = $subtotal + $tax + $service;
```

- Tarif disimpan di tabel `settings` (default 10 & 5) agar bisa diubah admin.
- Format tampilan: `Rp 115.000` (helper `Money::rupiah()`).

## 7. Nomor Pesanan

- Format `ORD-YYMMDD-XXX`, contoh `ORD-261126-007`.
- Generator memakai transaksi + `lockForUpdate` pada counter harian (tabel `order_counters` atau hitung `max` per prefix), dengan unique index pada `orders.number` sebagai pengaman terakhir.
- Retry maksimal 3× jika terjadi benturan.

## 8. Akses Status Pesanan

- `orders.access_token` (UUID) dibuat saat order dibuat.
- URL status: `/order/{number}?token={uuid}`; jika token tidak cocok → 404.
- Endpoint JSON `/order/{number}/status?token=...` mengembalikan `status`, `payment_status`, dan timestamp. Hanya data milik order tersebut (tanpa data pelanggan lain).

## 9. Kitchen Display

- Halaman `/kitchen` adalah satu halaman Blade full-screen (`resources/views/kitchen/board.blade.php`) yang di-render oleh `KitchenBoardController@index`.
- Papan memuat ulang data via `fetch('/kitchen/orders')` setiap 5 detik, lalu merender ulang kartu antrean tanpa reload halaman.
- Query: pesanan `confirmed`/`preparing` diurutkan `confirmed_at`, eager load `items`, `table`.
- Aksi `start(order)`, `markItemReady(item)`, `markOrderReady(order)` dikirim sebagai `POST` ke route khusus dan merespons JSON agar papan bisa diperbarui.
- Semua aksi memakai policy + transisi status yang valid; akses dibatasi role `kitchen`/`admin` lewat middleware.

## 10. QR Code

- `QrCodeService::svg(RestaurantTable $table): string` memakai `endroid/qr-code`.
- Ditampilkan di halaman detail meja (admin) dan bisa diunduh SVG (cetak tajam).
- Tidak menyimpan file QR di disk; digenerate on-the-fly agar token bisa dirotasi.

## 11. Keamanan

| Area | Kontrol |
| --- | --- |
| Form publik | CSRF, validasi `FormRequest`, `throttle` checkout (10/menit) & booking (5/menit) |
| Otorisasi | Policy untuk Order/Booking/Menu; middleware `role` untuk panel |
| Mass assignment | `$fillable` eksplisit; nominal & status **tidak** diisi dari request |
| Akses order | `access_token` acak, bukan ID berurutan |
| XSS | Escaping Blade default; konten admin di-escape, tidak ada `{!! !!}` untuk input user |
| Login staf | Laravel session auth + throttle login; tidak ada registrasi publik |
| Upload | Validasi mime/ukuran, simpan di `storage/app/public`, bukan `public/` langsung |

## 12. Performa

- Index: `menus.slug`, `menus.category_id`, `orders.status`, `orders.created_at`, `bookings.booking_date`, `restaurant_tables.qr_token` (unique).
- Eager loading di semua listing (`with(['items','table'])`).
- Gambar menu: `loading="lazy"`, ukuran maksimal 800×800, format WebP bila memungkinkan.
- Halaman menu di-cache 60 detik (`Cache::remember`) dan di-flush saat admin mengubah menu.
- Polling ringan: payload JSON < 1 KB, interval ≥ 5 detik.

## 13. Deployment (rencana)

| Langkah | Perintah |
| --- | --- |
| Build aset | `npm ci && npm run build` |
| Migrasi | `php artisan migrate --force` |
| Storage | `php artisan storage:link` |
| Cache | `php artisan config:cache route:cache view:cache` |
| Docroot | arahkan ke `public/` |

Tidak butuh queue worker atau cron untuk MVP (semua sinkron).

## 14. Architecture Decision Records (ringkas)

| ID | Keputusan | Alternatif yang ditolak | Alasan |
| --- | --- | --- | --- |
| ADR-01 | Panel back-office manual (Blade + controller) | Panel admin pihak ketiga, Nova | Kontrol penuh UI & otorisasi, tanpa dependensi panel tambahan, konsisten dengan Bootstrap publik |
| ADR-02 | Role sebagai enum kolom `users.role` | — | 4 role statis (admin/kasir/kitchen), tidak butuh paket permission tambahan |
| ADR-03 | Nominal integer rupiah | decimal/float | Menghindari galat pembulatan |
| ADR-04 | Polling 5 detik | WebSocket/Reverb, SSE | Sederhana, cukup untuk 1 outlet; mudah di-upgrade |
| ADR-05 | Cart di session | Cart di database | Tidak perlu login; data sementara |
| ADR-06 | Snapshot harga di `order_items` | Relasi harga ke `menus` | Histori tidak berubah saat harga diubah |
| ADR-07 | QR digenerate server-side (SVG) | Library JS di browser | Bisa dicetak tajam, token tidak terekspos di JS |
| ADR-08 | Bootstrap untuk seluruh UI | Tailwind | Sudah terpasang, tim familiar, satu sistem style untuk publik & staf |
| ADR-09 | Kitchen sebagai halaman Blade + polling | Livewire, custom page pihak ketiga | Sederhana, layout staf seragam, tanpa dependensi tambahan |
