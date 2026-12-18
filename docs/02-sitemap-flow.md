# Sitemap & Flow

| Field | Nilai |
| --- | --- |
| Versi | 0.1 (Draft) |
| Status | Review |
| Referensi | [01-prd.md](01-prd.md) |

## 1. Peta Halaman

### 1.1 Halaman Publik (tamu)

```
/                          Home (company profile)
├── /menu                  Menu (butuh sesi meja untuk checkout)
│   └── /menu/{slug}       Detail menu (modal/halaman)
├── /t/{token}             Pintu masuk QR meja → set sesi → redirect /menu
├── /cart                  Keranjang
├── /checkout              Konfirmasi & kirim pesanan
├── /order/{nomor}         Status pesanan (akses pakai token)
├── /status                Status demo (DemoOrder)
├── /booking               Form booking meja
├── /booking/{kode}        Status booking
├── /about                 Tentang
├── /service               Layanan
├── /team                  Tim
├── /testimonial           Testimoni
├── /contact               Kontak
└── /login                 Login staf (Laravel Breeze)
```

Catatan keputusan:
- `/register` **dihapus** dari halaman publik (customer tidak punya akun di MVP). URL lama diarahkan ke `/login`.
- Halaman company profile tetap ada karena bagian dari identitas restoran dan portfolio.
- `/cart` dan `/checkout` tanpa sesi meja → redirect ke `/menu` dengan pesan "Scan QR di meja untuk memesan". Halaman `/order/*` memakai `access_token` untuk melihat status.

### 1.2 Halaman Staf

```
/admin                     Panel admin (Blade manual) — role: admin
├── Dashboard              Ringkasan hari ini
├── Pesanan                Lihat pesanan
├── Booking                Approve / tolak booking
├── Menu                   CRUD + upload gambar
├── Meja                   CRUD + generate/unduh QR
├── Laporan                Laporan penjualan & pembayaran
└── Profil                 Kategori, Pengguna, Pengaturan, Logout

/kasir                     Panel kasir (Blade manual) — role: kasir (admin juga bisa)
├── Pesanan                Konfirmasi, tandai lunas, batalkan, selesaikan
├── Booking                Approve / tolak booking
└── Riwayat pembayaran     Histori transaksi kasir

/kitchen                   Panel kitchen (Blade manual) — role: kitchen (admin juga bisa)
├── Antrean                Pesanan confirmed/preparing, polling 5 detik
└── Riwayat                Pesanan siap/selesai
```

Catatan: ketiga panel staf memakai tabel `users` dan guard `web` yang sama. Login staf tunggal di `/login` (Laravel Breeze); akses panel dibatasi middleware `EnsureAdminRole`, `EnsureKasirRole`, dan `EnsureKitchenRole`. Navigasi memakai header atas + navbar horizontal per role.

## 2. Route & Nama Route

### 2.1 Publik

| Method | URI | Name | Middleware | Keterangan |
| --- | --- | --- | --- | --- |
| GET | `/` | `home` | web | Home |
| GET | `/about` | `about` | web | Tentang |
| GET | `/service` | `service` | web | Layanan |
| GET | `/team` | `team` | web | Tim |
| GET | `/testimonial` | `testimonial` | web | Testimoni |
| GET | `/contact` | `contact` | web | Kontak |
| GET | `/t/{token}` | `table.enter` | web | Set sesi meja |
| GET | `/menu` | `menu` | web | Katalog |
| GET | `/menu/{slug}` | `menu.show` | web | Detail menu |
| GET | `/cart` | `cart` | `web`, `table.session` | Keranjang |
| POST | `/cart/add/{menu}` | `cart.add` | `web`, `table.session` | Tambah item |
| PATCH | `/cart/update/{menu}` | `cart.update` | `web`, `table.session` | Ubah qty |
| DELETE | `/cart/remove/{menu}` | `cart.remove` | `web`, `table.session` | Hapus item |
| GET | `/checkout` | `checkout` | `web`, `table.session` | Form checkout |
| POST | `/checkout` | `checkout.store` | `web`, `table.session`, `throttle:10,1` | Buat pesanan |
| GET | `/order/{number}` | `order.show` | `web` | Status pesanan (token di query) |
| GET | `/order/{number}/status` | `order.status` | `web` | JSON polling status |
| GET | `/status` | `status` | web | Status demo memakai `DemoOrder` |
| GET | `/booking` | `booking` | web | Form booking |
| POST | `/booking` | `booking.store` | `web` | Simpan booking |
| GET | `/booking/{code}` | `booking.show` | web | Status booking |
| GET | `/login` | `login` | web | Login staf (Breeze) |
| GET | `/register` | — | web | Redirect `/login` |

### 2.2 Staf

| URI | Akses | Keterangan |
| --- | --- | --- |
| `/admin` | role `admin` | Dashboard admin |
| `/admin/categories` | role `admin` | CRUD kategori |
| `/admin/menus` | role `admin` | CRUD menu |
| `/admin/tables` | role `admin` | CRUD meja + QR |
| `/admin/users` | role `admin` | CRUD staf |
| `/admin/settings` | role `admin` | Pengaturan |
| `/admin/laporan` | role `admin` | Laporan penjualan & pembayaran |
| `/kasir` | role `kasir`, `admin` | Panel pesanan kasir |
| `/kasir/booking` | role `kasir`, `admin` | Approve / tolak booking |
| `/kasir/pembayaran` | role `kasir`, `admin` | Riwayat pembayaran |
| `/kitchen` | role `kitchen`, `admin` | Antrean kitchen |
| `/kitchen/riwayat` | role `kitchen`, `admin` | Riwayat pesanan dapur |

## 3. Alur

### 3.1 Dine-in: dari scan sampai selesai

```mermaid
flowchart TD
    A[Tamu scan QR meja] --> B{Token valid?}
    B -- tidak --> B1[404 / minta scan ulang]
    B -- ya --> C[Sesi meja aktif]
    C --> D[Lihat menu per kategori]
    D --> E[Tambah ke cart]
    E --> F{Cart kosong?}
    F -- ya --> D
    F -- tidak --> G[Checkout: nama opsional + catatan]
    G --> H[Pesanan dibuat: pending, unpaid]
    H --> I[Halaman status pesanan]
    I --> J[Kasir konfirmasi]
    J --> K[Kitchen proses]
    K --> L[Ready]
    L --> M[Kasir selesaikan]
    M --> N[Status completed + meja available]
```

### 3.2 Kasir

```mermaid
flowchart LR
    A[Pesanan pending] -->|Konfirmasi| B[confirmed]
    B --> C[Kitchen: preparing]
    C --> D[ready]
    B --> E[Tandai lunas]
    E --> F{ready dan paid?}
    D --> F
    F -->|ya| G[Selesaikan]
    G --> H[completed]
    F -->|belum| I[Tunggu]
    A -->|Batalkan + alasan| X[cancelled]
    B -->|Batalkan + alasan| X
```

### 3.3 Kitchen

```mermaid
flowchart TD
    A[Polling 5 detik] --> B{Ada pesanan confirmed?}
    B -- tidak --> A
    B -- ya --> C[Tampilkan kartu antrean]
    C --> D[Mulai: preparing]
    D --> E[Tandai item siap]
    E --> F{Semua item siap?}
    F -- tidak --> E
    F -- ya --> G[Order ready]
    G --> H[Kasir menyelesaikan]
```

### 3.4 Booking

```mermaid
flowchart TD
    A[Tamu isi form booking] --> B[Booking pending + kode]
    B --> C[Kasir/Admin review]
    C -->|Approve| D[confirmed + meja opsional]
    C -->|Tolak| E[cancelled + alasan]
    D --> F[Tamu datang, meja disiapkan]
    F --> G[completed]
```

## 4. Inventaris Halaman

| Halaman | Kondisi awal | Target M1 (redesign) | Fitur baru |
| --- | --- | --- | --- |
| Home | Template Bootstrap | Redesign mobile-first | CTA "Lihat Menu", info jam buka |
| About | Template | Redesign | — |
| Service | Template | Redesign | — |
| Team | Template | Redesign | — |
| Testimonial | Template | Redesign | — |
| Contact | Template | Redesign | Form kontak (mailto/validasi) |
| Menu | Template, data statis config | Redesign | Kategori dari DB, badge "Habis", tombol tambah |
| Detail menu | Template (`menu-show`) | Redesign | Qty picker, catatan item |
| Cart | Template statis | Redesign | Qty, hapus, ringkasan pajak/service |
| Checkout | Template statis | Redesign | Validasi, ringkasan, submit |
| Status pesanan | **Belum ada** | Baru | Stepper status + polling |
| Booking | Template statis | Redesign | Form + validasi + kode booking |
| Status booking | **Belum ada** | Baru | Status + detail |
| Login/Register | Template statis | Dihapus/dialihkan | Login staf via Breeze |
| Admin panel | **Belum ada** | Blade manual | CRUD + dashboard |
| Kasir panel | **Belum ada** | Blade manual | Aksi pesanan |
| Kitchen display | **Belum ada** | Blade + polling | Antrean + polling |

Status akhir M1-M4: seluruh halaman di atas sudah diimplementasikan. Panel staf memakai Blade manual (bukan Filament); `/admin/laporan`, `/kasir/pembayaran`, dan `/kitchen/riwayat` ditambahkan setelah M4.

## 5. Navigasi

### Publik (mobile-first)

- **Header:** logo + tombol menu (off-canvas). Di halaman order, header diganti app bar ringkas.
- **Bottom bar (khusus alur order):** Menu · Cart (badge qty) · Pesanan.
- **Footer:** info kontak, jam buka, tautan cepat, kredit template.

### Staf

- Panel staf memakai header atas: logo, search, notifikasi, dan dropdown profil.
- Navigasi horizontal per role:
  - **Admin:** Dashboard, Pesanan, Booking, Menu, Meja, Laporan. Dropdown profil: Kategori, Pengguna, Pengaturan, Logout.
  - **Kasir:** Pesanan, Booking, Riwayat pembayaran. Dropdown profil: Logout.
  - **Kitchen:** Antrean, Riwayat. Dropdown profil: Logout.
- Active state navbar mengikuti route saat ini; navbar dapat di-scroll horizontal bila item banyak.
- Kitchen memakai halaman Blade penuh dengan polling 5 detik, bukan sidebar Filament.
