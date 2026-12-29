# Testing Strategy

| Field | Nilai |
| --- | --- |
| Versi | 0.1 (Draft) |
| Status | Review |
| Tools | PHPUnit 11, Laravel Test, `php artisan test` |
| DB test | PostgreSQL `restoran_test` (lihat `phpunit.xml`) |
| Referensi | [01-prd.md](01-prd.md), [06-roadmap.md](06-roadmap.md) |

## 1. Prinsip

1. **Test alur, bukan sekadar method.** Fokus pada apa yang dilakukan user.
2. **Satu alur kritis = minimal satu feature test** (happy path + satu kasus gagal).
3. **Uang diuji secara eksplisit** — pajak, service, pembulatan, total.
4. **Jangan test framework.** Cukup test logika milik kita.
5. **Test harus deterministik** — waktu di-freeze (`travelTo`), data dari factory.

## 2. Piramida Test

| Lapis | Jumlah | Contoh |
| --- | --- | --- |
| Unit | ~10 | `OrderCalculator`, `OrderNumberGenerator`, `Money`, transisi enum |
| Feature | ~20 | Cart, checkout, status order, panel akses, booking, kitchen |
| Manual QA | 1 checklist | Responsif, aksesibilitas, demo end-to-end |

## 3. Konvensi

- Lokasi: `tests/Unit`, `tests/Feature`.
- Nama method: `test_<perilaku>_<kondisi>` (contoh: `test_checkout_menghitung_pajak_dan_service`).
- Gunakan `RefreshDatabase` pada feature test.
- Factory wajib untuk semua model yang dipakai test.
- Assertion status HTTP + isi database + tampilan (`assertSee`).

## 4. Unit Test

| ID | Target | Kasus |
| --- | --- | --- |
| UT-01 | `OrderCalculator` | Subtotal 100.000 → pajak 10.000, service 5.000, total 115.000 |
| UT-02 | `OrderCalculator` | Subtotal 33.333 → pembulatan benar (pajak 3.333, service 1.667, total 38.333) |
| UT-03 | `OrderCalculator` | Subtotal 0 → semua 0 (tidak error) |
| UT-04 | `OrderCalculator` | Tarif diambil dari settings (ubah ke 11%/6%) |
| UT-05 | `OrderNumberGenerator` | Format `ORD-YYMMDD-001` untuk order pertama hari itu |
| UT-06 | `OrderNumberGenerator` | Order berikutnya increment; beda hari reset ke 001 |
| UT-07 | `OrderStatus` | Transisi valid: pending→confirmed→preparing→ready→completed |
| UT-08 | `OrderStatus` | Transisi invalid ditolak (mis. pending→completed) |
| UT-09 | `Money` | `rupiah(115000)` → `Rp 115.000` |
| UT-10 | `BookingStatus` | Transisi valid/invalid booking |

## 5. Feature Test

### 5.1 Katalog & Sesi Meja

| ID | Skenario | Ekspektasi |
| --- | --- | --- |
| FT-01 | Buka `/menu` tanpa sesi | 200, tampil tombol/info scan QR, tombol tambah tidak membuat order |
| FT-02 | Buka `/t/{token}` valid | Redirect `/menu`, session berisi `table_id`, tampil "Meja 05" |
| FT-03 | Buka `/t/{token}` tidak valid | 404 |
| FT-04 | Menu `is_available=false` | Tampil "Habis", tidak bisa ditambahkan (POST ditolak) |
| FT-05 | Filter kategori | Hanya item kategori tersebut yang tampil |

### 5.2 Cart

| ID | Skenario | Ekspektasi |
| --- | --- | --- |
| FT-06 | Tambah item | Session cart bertambah, total benar |
| FT-07 | Tambah item sama 2× | Qty menjadi 2, bukan 2 baris |
| FT-08 | Ubah qty ke 0 | Item terhapus dari cart |
| FT-09 | Hapus item | Cart kosong, empty state tampil |
| FT-10 | Cart tanpa sesi meja | Redirect + flash message |

### 5.3 Checkout

| ID | Skenario | Ekspektasi |
| --- | --- | --- |
| FT-11 | Checkout cart valid | Order dibuat `pending`/`unpaid`, nomor format benar, snapshot harga tersimpan |
| FT-12 | Total pesanan | `subtotal`, `tax`, `service`, `total` sesuai kalkulasi |
| FT-13 | Checkout cart kosong | Ditolak, redirect ke cart |
| FT-14 | Nama > 100 karakter | Error validasi, tidak ada order dibuat |
| FT-15 | Double submit | Hanya 1 order dibuat (rate limit / guard) |
| FT-16 | Checkout tanpa sesi meja | Ditolak |
| FT-17 | Harga menu berubah setelah order | `order_items.unit_price` tetap harga lama |

### 5.4 Status Pesanan

| ID | Skenario | Ekspektasi |
| --- | --- | --- |
| FT-18 | Buka status dengan token benar | 200, tampil nomor & status |
| FT-19 | Buka status dengan token salah | 404 |
| FT-20 | Endpoint JSON status | Mengembalikan status terbaru, tanpa data order lain |
| FT-21 | Order dibatalkan | Status `cancelled` + alasan tampil |

### 5.5 Kasir

| ID | Skenario | Ekspektasi |
| --- | --- | --- |
| FT-22 | Kasir konfirmasi order | Status `confirmed`, `confirmed_by` terisi |
| FT-23 | Kasir tandai lunas | `payment_status=paid`, baris `payments` dibuat |
| FT-24 | Kasir selesaikan order belum lunas | Ditolak |
| FT-25 | Kasir batalkan order + alasan | Status `cancelled`, alasan tersimpan |
| FT-26 | Role kitchen buka `/kasir` | 403 |

### 5.6 Kitchen

| ID | Skenario | Ekspektasi |
| --- | --- | --- |
| FT-27 | Antrean menampilkan order `confirmed` | Hanya order confirmed/preparing yang tampil |
| FT-28 | Mulai order | Status `preparing` |
| FT-29 | Tandai semua item siap | Order `ready` |
| FT-30 | Tandai sebagian item | Order tetap `preparing`, item lain `pending` |
| FT-31 | Role kasir buka `/kitchen` | 403 |

> Kitchen board adalah halaman Blade + JavaScript polling, bukan Filament/Livewire. Aksi diuji lewat HTTP feature test; akses panel diuji lewat HTTP (`/kitchen` → 200/403).

### 5.7 Booking

| ID | Skenario | Ekspektasi |
| --- | --- | --- |
| FT-32 | Submit booking valid | Tersimpan `pending`, kode unik, redirect status |
| FT-33 | Tanggal lampau | Error validasi |
| FT-34 | Jam di luar operasional | Error validasi |
| FT-35 | Jumlah orang 0 / 21 | Error validasi |
| FT-36 | Approve booking | Status `confirmed`, `handled_by` terisi |
| FT-37 | Tolak booking | Status `cancelled` + alasan |
| FT-38 | Buka status booking dengan kode | 200, status benar |

### 5.8 Akses Panel

| ID | Skenario | Ekspektasi |
| --- | --- | --- |
| FT-39 | Admin buka `/admin` | 200 |
| FT-40 | Kasir buka `/admin` | 403 |
| FT-41 | Kitchen buka `/admin` | 403 |
| FT-42 | Guest buka `/kasir` | redirect login |
| FT-43 | User `is_active=false` login | Ditolak |

### 5.9 Halaman Baru (M5 Fase 2)

| ID | Skenario | Ekspektasi |
|----|----------|------------|
| FT-44 | Admin buka `/admin/laporan` | 200, tampilkan statistik |
| FT-45 | Kasir buka `/admin/laporan` | 403 |
| FT-46 | Kasir buka `/kasir/pembayaran` | 200, tampilkan daftar pembayaran |
| FT-47 | Kitchen buka `/kasir/pembayaran` | 403 |
| FT-48 | Kitchen buka `/kitchen/riwayat` | 200, tampilkan pesanan selesai |
| FT-49 | Admin buka `/kitchen/riwayat` | 200 |
| FT-50 | Guest diakses ke halaman baru | Redirect ke `/login` |

Catatan di dokumentasi: test untuk halaman baru (`/admin/laporan`, `/kasir/pembayaran`, `/kitchen/riwayat`) **sudah ditambahkan** di M5 Fase 4.

## 6. Factory & Seeder Test

| Factory | State khusus |
| --- | --- |
| `CategoryFactory` | `inactive()` |
| `MenuFactory` | `unavailable()`, `featured()` |
| `RestaurantTableFactory` | `occupied()` |
| `OrderFactory` | `pending()`, `confirmed()`, `paid()`, `completed()`, `cancelled()` |
| `OrderItemFactory` | `ready()` |
| `BookingFactory` | `pending()`, `confirmed()` |
| `UserFactory` | `admin()`, `kasir()`, `kitchen()`, `inactive()` |

Gunakan `DatabaseSeeder` yang sama untuk demo agar data test dan demo tidak menyimpang jauh.

## 7. Manual QA Checklist

### 7.1 Perangkat

- [ ] 360×640 (Android kecil)
- [ ] 390×844 (iPhone 12–15)
- [ ] 768×1024 (tablet)
- [ ] 1440×900 (desktop)
- [ ] Tidak ada horizontal scroll di semua halaman

### 7.2 Browser

- [ ] Chrome desktop & Android
- [ ] Safari iOS (atau WebKit)
- [ ] Firefox desktop

### 7.3 Alur Demo

- [ ] Scan QR meja → menu tampil dengan nama meja
- [ ] Tambah 3 item, ubah qty, hapus 1 item
- [ ] Checkout tanpa nama → order `Tamu`
- [ ] Status pesanan update saat kasir konfirmasi
- [ ] Kasir tandai lunas → badge "Lunas"
- [ ] Kitchen mulai & selesaikan item
- [ ] Kasir selesaikan → status `completed`, meja `available`
- [ ] Booking: submit → approve → status berubah
- [ ] Login Breeze: admin/kasir/kitchen masuk dan logout
- [ ] Navbar horizontal menampilkan menu sesuai role
- [ ] Admin buka `/admin/laporan` dan filter tanggal
- [ ] Kasir buka `/kasir/pembayaran` dan filter metode/status
- [ ] Kitchen buka `/kitchen/riwayat`
- [ ] Logout staf → panel tidak bisa diakses

### 7.4 Kasus Negatif

- [ ] Scan token ngawur → 404 yang ramah
- [ ] Checkout cart kosong
- [ ] Submit form booking dengan tanggal kemarin
- [ ] Buka status order dengan token salah
- [ ] Matikan jaringan saat polling → muncul retry, tidak crash

## 8. Performance & Accessibility

| Cek | Target | Alat |
| --- | --- | --- |
| Lighthouse mobile (home, menu) | Performance ≥ 90, A11y ≥ 90 | Chrome DevTools |
| Jumlah query halaman menu | ≤ 10 | Laravel Debugbar (dev) |
| Ukuran gambar menu | ≤ 200 KB/gambar | — |
| Kontras teks | ≥ 4.5:1 | axe DevTools |
| Navigasi keyboard | Semua field & tombol reachable | Manual |
| Label form | Semua input punya label | Manual / axe |

### 8.1 Hasil Lighthouse M1 (4 Des 2026)

| Halaman | Performance | Accessibility | FCP | LCP | CLS |
| --- | --- | --- | --- | --- | --- |
| `/` | **99** | **100** | 1,4 s | 2,1 s | 0 |
| `/menu` | **93** | **100** | 2,4 s | 2,7 s | 0 |

Perintah:

```bash
npx lighthouse@12 http://127.0.0.1:8000/ \
  --only-categories=performance,accessibility \
  --chrome-flags="--headless=new" --view
```

Catatan:
- `php artisan serve` tidak mengirim gzip/brotli atau cache header, sehingga audit
  `uses-text-compression` dan `uses-long-cache-ttl` tetap merah. Di produksi aktifkan
  kompresi + cache immutable untuk `public/build/*`.
- CSS publik dipangkas dengan PurgeCSS (193 KB → 66 KB) dan hanya memuat komponen
  Bootstrap yang dipakai. JS hanya memuat `Collapse` + `Tab` (143 KB → 23 KB).
- Font self-hosted (Fraunces/Heebo/Pacifico latin subset) dan Bootstrap Icons
  di-subset ke 38 ikon (4 KB), jadi tidak ada request ke Google Fonts/CDN.
- Gambar memakai WebP dengan varian `card-` (800 px) dan `thumb-` (160 px).

## 9. Security Checklist

- [ ] CSRF aktif di semua form (POST/PATCH/DELETE)
- [ ] Validasi server-side untuk semua input publik
- [ ] Otorisasi per role diuji (FT-26, FT-31, FT-39–43)
- [ ] Status & nominal tidak bisa diubah dari request publik
- [ ] Token order acak & tidak bisa ditebak
- [ ] Rate limit checkout & booking aktif
- [ ] Upload gambar divalidasi tipe & ukuran
- [ ] Tidak ada `{!! !!}` untuk input user
- [ ] Debug mode mati saat demo (`APP_DEBUG=false`)

## 10. Severity Bug

| Level | Definisi | Contoh | Tindakan |
| --- | --- | --- | --- |
| **S1** | Alur utama gagal | Checkout error, order tidak tersimpan | Perbaiki sebelum lanjut |
| **S2** | Data salah | Total pajak salah, status tidak konsisten | Perbaiki di milestone yang sama |
| **S3** | UI/UX mengganggu | Layout rusak di 1 breakpoint | Masuk backlog milestone |
| **S4** | Kosmetik | Typo, ikon kurang pas | Backlog polish |

## 11. Perintah

```bash
php artisan test                 # semua test
php artisan test --filter=Checkout
php artisan test tests/Unit
vendor/bin/pint --test           # cek format tanpa mengubah
```

## 12. Definition of Done (Testing)

- [ ] Semua test hijau di lokal
- [ ] Test baru ditambahkan untuk fitur baru
- [ ] Manual QA checklist bagian 7.3 lulus
- [ ] Tidak ada bug S1/S2 terbuka
- [ ] Checklist keamanan bagian 9 lulus sebelum demo
