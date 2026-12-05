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
├── /booking               Form booking meja
├── /booking/{kode}        Status booking
├── /about                 Tentang
├── /service               Layanan
├── /team                  Tim
├── /testimonial           Testimoni
├── /contact               Kontak
└── /login                 Redirect ke login staf (Filament)
```

Catatan keputusan:
- `/register` **dihapus** dari halaman publik (customer tidak punya akun di MVP). URL lama diarahkan ke `/login`.
- Halaman company profile tetap ada karena bagian dari identitas restoran dan portfolio.
- `/cart`, `/checkout`, `/order/*` tanpa sesi meja → redirect ke `/menu` dengan pesan "Scan QR di meja untuk memesan".

### 1.2 Halaman Staf

```
/admin                     Filament panel — role: admin
├── Dashboard              Ringkasan hari ini
├── Kategori               CRUD
├── Menu                   CRUD + upload gambar
├── Meja                   CRUD + generate/unduh QR
├── Booking                Approve / tolak
├── Pesanan                Lihat semua (read-only + aksi terbatas)
├── Pengguna               CRUD staf + role
└── Pengaturan             Pajak, service, jam operasional, identitas

/kasir                     Filament panel — role: kasir (admin juga bisa)
├── Pesanan                Konfirmasi, tandai lunas, batalkan, selesaikan
├── Pembayaran             Riwayat pembayaran hari ini
├── Booking                Approve / tolak
└── Meja                   Status meja (available/occupied/reserved)

/kitchen                   Filament panel — role: kitchen (admin juga bisa)
└── Antrean                Custom page: pesanan confirmed/preparing, polling 5 detik
```

Catatan: ketiga panel staf memakai tabel `users` dan guard yang sama. Login tiap panel: `/admin/login`, `/kasir/login`, `/kitchen/login`.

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
| POST | `/cart/{menu}` | `cart.add` | `web`, `table.session` | Tambah item |
| PATCH | `/cart/{menu}` | `cart.update` | `web`, `table.session` | Ubah qty |
| DELETE | `/cart/{menu}` | `cart.remove` | `web`, `table.session` | Hapus item |
| GET | `/checkout` | `checkout` | `web`, `table.session` | Form checkout |
| POST | `/checkout` | `checkout.store` | `web`, `table.session`, `throttle:10,1` | Buat pesanan |
| GET | `/order/{order:number}` | `order.show` | `web` | Status pesanan (token di query) |
| GET | `/order/{order:number}/status` | `order.status` | `web` | JSON polling status |
| GET | `/booking` | `booking` | web | Form booking |
| POST | `/booking` | `booking.store` | `web`, `throttle:5,1` | Simpan booking |
| GET | `/booking/{code}` | `booking.show` | web | Status booking |
| GET | `/login` | `login` | web | Redirect login staf |
| GET | `/register` | — | web | Redirect `/login` |

### 2.2 Staf

| URI | Akses | Keterangan |
| --- | --- | --- |
| `/admin/*` | role `admin` | Filament panel admin |
| `/kasir/*` | role `kasir`, `admin` | Filament panel kasir |
| `/kitchen/*` | role `kitchen`, `admin` | Filament panel kitchen (custom page antrean) |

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

| Halaman | Kondisi sekarang | Target M1 (redesign) | Fitur baru |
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
| Login/Register | Template statis | Dihapus/dialihkan | Login staf via Filament |
| Admin panel | **Belum ada** | Filament | CRUD + dashboard |
| Kasir panel | **Belum ada** | Filament | Aksi pesanan |
| Kitchen display | **Belum ada** | Filament custom page | Antrean + polling |

## 5. Navigasi

### Publik (mobile-first)

- **Header:** logo + tombol menu (off-canvas). Di halaman order, header diganti app bar ringkas.
- **Bottom bar (khusus alur order):** Menu · Cart (badge qty) · Pesanan.
- **Footer:** info kontak, jam buka, tautan cepat, kredit template.

### Staf

- Filament: sidebar standar, dikelompokkan per modul.
- Kitchen: panel Filament dengan satu halaman (sidebar minimal), header berisi jam, jumlah antrean, dan indikator sinkronisasi.
