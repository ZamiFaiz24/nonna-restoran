# Restoran

Website restoran berbasis **Laravel 12** dengan konsep **trattoria Italia modern** (mid-range).
Halaman publik memakai Blade + Bootstrap 5.3 lewat Vite, dengan design system sendiri
(`/styleguide`).

Rencana produk: aplikasi **dine-in QR ordering** (tamu scan QR meja → pesan → kasir → dapur).
Lihat [docs/00-index.md](docs/00-index.md) untuk PRD, arsitektur, database, UI spec, roadmap,
dan strategi testing.

## Kebutuhan

- PHP 8.2+ dengan ekstensi `pdo_pgsql`
- Composer
- Node.js 20+ & npm
- PostgreSQL 16 (service berjalan di port `5432`)

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
```

### Database

`.env.example` sudah memakai PostgreSQL dengan kredensial dev berikut:

| Setting | Nilai |
| --- | --- |
| Database | `restoran` |
| Database test | `restoran_test` |
| User | `restoran` |
| Password | `restoran_dev` |

Buat role dan database (sekali saja):

```bash
psql -U postgres -c "CREATE ROLE restoran LOGIN PASSWORD 'restoran_dev';"
psql -U postgres -c "CREATE DATABASE restoran OWNER restoran;"
psql -U postgres -c "CREATE DATABASE restoran_test OWNER restoran;"
```

Lalu jalankan migrasi:

```bash
php artisan migrate
php artisan serve
```

Buka `http://127.0.0.1:8000`. Style guide ada di `http://127.0.0.1:8000/styleguide`
(hanya environment `local`).

Saat mengembangkan tampilan, jalankan dua terminal:

```bash
php artisan serve
npm run dev
```

## Struktur

```
resources/views/
├── layouts/
│   ├── base.blade.php         # layout publik baru: font, Vite, tanpa style.css template
│   └── app.blade.php          # layout template lama (arsip, tidak dipakai halaman baru)
├── partials/
│   ├── site-navbar.blade.php  # navbar design system
│   ├── site-footer.blade.php
│   ├── page-head.blade.php    # breadcrumb + eyebrow + judul + lead
│   ├── cta-band.blade.php     # band booking terracotta
│   ├── dish-card.blade.php    # kartu menu
│   ├── team-card.blade.php    # kartu tim (halaman /team)
│   ├── team-mini.blade.php    # preview tim (halaman /about)
│   ├── quote-card.blade.php   # kartu testimoni
│   ├── navbar.blade.php       # partial lama
│   ├── footer.blade.php
│   └── page-header.blade.php
├── pages/                     # semua halaman publik
├── styleguide/                # /styleguide
└── auth/
    └── login.blade.php        # portal staf (pratinjau M1)

resources/sass/
├── app.scss                   # fonts → icons → tokens → bootstrap → components
├── _fonts.scss                # @font-face self-hosted (Fraunces, Heebo, Pacifico)
├── _icons.scss                # Bootstrap Icons subset (hanya ikon yang dipakai)
├── _tokens.scss               # warna, font, radius, shadow (G3 Modern Trattoria)
└── _components.scss           # komponen publik + style guide

resources/fonts/               # woff2 latin subset
postcss.config.js              # PurgeCSS: buang utility Bootstrap yang tidak dipakai

config/menu.php                # data menu statis (11 item, 5 kategori, harga rupiah)
config/team.php                # 4 anggota tim
config/testimonials.php        # 6 testimoni tamu
config/demo-order.php          # keranjang demo untuk cart/checkout/status
app/Support/DemoOrder.php      # perhitungan subtotal, pajak 10%, service 5%, total
```

Aset gambar ada di `public/img/`. Halaman publik memakai **WebP** dengan varian
`card-` (800 px) dan `thumb-` (160 px); JPG asli disimpan sebagai sumber. Aset
template lama (`css/`, `js/`, `lib/`) sudah tidak dipakai halaman baru dan menjadi
kandidat pembersihan di M5.

Build produksi memakai Vite + PurgeCSS. Font dan Bootstrap Icons di-host lokal,
jadi tidak ada request ke Google Fonts/CDN. Hasil Lighthouse mobile M1: home
**99** Performance / **100** Accessibility, menu **93** / **100**.

## Alur demo

Semua halaman publik sudah memakai design system baru. Untuk mencoba alur pesanan:

1. Buka `/menu`, pilih menu, lalu klik card.
2. `/cart` — ubah qty atau hapus item; total dihitung ulang (demo, belum tersimpan).
3. `/checkout` — isi nama/WhatsApp, pilih pembayaran kasir, kirim; muncul link status.
4. `/status` — contoh timeline pesanan `RST-0524`.

Form booking, contact, dan checkout memakai validasi HTML + pesan sukses demo.
Persistensi ke database masuk M2–M4.

`/login` menampilkan pratinjau portal staf (split-screen, teks Indonesia). Formnya
belum terhubung ke autentikasi; panel staf asli dipasang bersama Filament di M2.
`/register` dialihkan ke `/login` karena akun staf dibuat oleh admin.

## Routing

| URL | Nama route | View |
| --- | --- | --- |
| `/` | `home` | `pages.home` |
| `/about` | `about` | `pages.about` |
| `/service` | `service` | `pages.service` |
| `/menu` | `menu` | `pages.menu` |
| `/menu/{slug}` | `menu.show` | `pages.menu-show` |
| `/cart` | `cart` | `pages.cart` |
| `/checkout` | `checkout` | `pages.checkout` |
| `/status` | `status` | `pages.status` |
| `/booking` | `booking` | `pages.booking` |
| `/contact` | `contact` | `pages.contact` |
| `/team` | `team` | `pages.team` |
| `/testimonial` | `testimonial` | `pages.testimonial` |
| `/login` | `login` | `auth.login` (portal staf) |
| `/register` | `register` | redirect ke `/login` |
| `/styleguide` | `styleguide` | `styleguide.index` (local only) |

## Test

Test memakai database PostgreSQL terpisah (`restoran_test`), lihat `phpunit.xml`.

```bash
php artisan test
```
