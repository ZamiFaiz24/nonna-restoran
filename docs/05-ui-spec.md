# UI Specification

| Field | Nilai |
| --- | --- |
| Versi | 0.1 (Draft) |
| Status | Review |
| Framework | Bootstrap 5.3 (Vite) + CSS variabel |
| Konsep | Trattoria Italia modern, mid-range (Rp 45.000–145.000/item) |
| Style guide | `/styleguide` (hanya environment `local`) |
| Target utama | Mobile 390×844, lalu tablet & desktop |
| Referensi | [02-sitemap-flow.md](02-sitemap-flow.md) |

## 1. Prinsip

1. **Mobile-first** — desain dimulai dari 360px, desktop hanya penyesuaian.
2. **Satu aksi utama per layar** — hindari dua CTA besar bersaing.
3. **Tap target ≥ 44px**, jarak antar tombol ≥ 8px.
4. **Status selalu terlihat** — meja, jumlah cart, dan status pesanan tidak boleh tersembunyi.
5. **Uang selalu jelas** — subtotal, pajak, service, total ditampilkan terpisah.
6. **Gunakan komponen yang sama** — card menu, tombol, input tidak diduplikasi manual.

## 2. Design Token

Konsep visual: **Modern Trattoria** — kanvas krem hangat, tinta hampir hitam, aksen terracotta, gold, dan basil. Nama brand: **Nonna Trattoria**. Implementasi ada di `resources/sass/_tokens.scss` dan `_components.scss`; pratinjau di `/styleguide` (hanya environment `local`).

```css
:root {
  /* Netral */
  --canvas: #FAF7F2;       /* latar halaman */
  --surface: #FFFFFF;      /* kartu, panel */
  --ink: #1C1917;          /* heading, navbar, footer */
  --text: #44403C;         /* teks isi */
  --muted: #78716C;        /* caption, placeholder */
  --line: #EADFD6;         /* border, divider */

  /* Aksen */
  --brand: #C2410C;        /* CTA utama, link (teks putih) */
  --brand-hover: #9A3412;
  --gold: #CA8A04;         /* highlight, rating (wajib teks gelap) */
  --gold-soft: #FEF3C7;
  --basil: #15803D;        /* sukses, tersedia */
  --basil-soft: #DCFCE7;

  /* Status */
  --danger: #B91C1C;
  --danger-soft: #FEE2E2;
  --warning: #B45309;
  --warning-soft: #FEF3C7;
  --info: #1D4ED8;
  --info-soft: #DBEAFE;

  /* Bentuk & bayangan */
  --radius-sm: 6px;
  --radius-md: 12px;
  --radius-lg: 20px;
  --shadow-sm: 0 1px 2px rgba(28, 25, 23, .06);
  --shadow-md: 0 12px 32px rgba(28, 25, 23, .09);
}
```

| Elemen | Aturan |
| --- | --- |
| Font judul | **Fraunces** 600 (serif display, karakter editorial) |
| Font isi | **Heebo** 400/500 |
| Aksen script | Pacifico (hanya label kecil, maks 1 per layar) |
| Skala teks | 12 / 14 / 16 / 18 / 24 / 32 / 40 px |
| Spacing | kelipatan 4px (4, 8, 12, 16, 24, 32, 48, 64) |
| Container publik | maks 1140px, padding 16px |
| Container alur order | maks 480px, padding 16px |
| Radius | 6px input, 12px kartu kecil, 20px kartu besar |
| Radius tombol | 8px (bukan pill) — lebih tenang untuk nuansa trattoria |

Catatan kontras: putih di atas `--brand` = 5,2:1 (lolos AA); `--gold` hanya untuk latar dengan teks `--ink` (6,1:1); jangan pernah menaruh teks putih di atas `--gold`.

## 3. Layout

### 3.1 Halaman publik (company + menu)

```
┌──────────────────────────────┐
│ Header (logo + menu button)  │  sticky, tinggi 64px
├──────────────────────────────┤
│ Hero / Page title            │
│ Konten per halaman           │
│ ...                          │
├──────────────────────────────┤
│ Footer (kontak, jam, link)   │
└──────────────────────────────┘
```

### 3.2 Alur order (menu → cart → checkout → status)

```
┌──────────────────────────────┐
│ App bar: ←  Meja 05   [cart] │  sticky, 56px
├──────────────────────────────┤
│ Konten (scroll)              │
│                              │
├──────────────────────────────┤
│ Bottom bar: Menu Cart Pesanan│  fixed, 64px + safe-area
└──────────────────────────────┘
```

- Bottom bar hanya muncul di halaman alur order (bukan company profile).
- Badge jumlah item di tab Cart.
- `padding-bottom: 88px` pada konten agar tidak tertutup bottom bar.

## 4. Komponen

| Komponen | Varian | State | Catatan |
| --- | --- | --- | --- |
| `x-button` | primary, outline, ghost, danger | default, hover, disabled, loading | Loading menampilkan spinner + teks "Memproses…" |
| `x-app-bar` | with-back, with-cart | — | Judul = nama meja / nama halaman |
| `x-bottom-nav` | 3 item | active | Cart menampilkan badge qty |
| `x-category-chips` | scrollable | active | Bisa di-scroll horizontal, tanpa scrollbar terlihat |
| `x-menu-card` | list, grid | available, habis | Habis: gambar grayscale + badge "Habis", tombol disabled |
| `x-qty-stepper` | sm, md | min=1 | Tombol − disabled saat qty 1; hapus terpisah |
| `x-cart-item` | — | — | Nama, harga satuan, qty, subtotal, catatan |
| `x-order-summary` | — | — | Subtotal, pajak 10%, service 5%, total |
| `x-status-stepper` | horizontal, vertical | 5 langkah | Langkah aktif berwarna brand, selesai bercentang |
| `x-empty-state` | cart, order, menu | — | Ikon + 1 kalimat + 1 CTA |
| `x-skeleton` | card, text | — | Tampil saat data dimuat (polling pertama) |
| `x-badge` | success, warning, danger, neutral | — | Untuk status pesanan & pembayaran |
| `x-modal-sheet` | bottom sheet (mobile), modal (desktop) | — | Detail menu & konfirmasi batal |
| `x-toast` | success, error | auto-dismiss 3s | Pojok atas (mobile: atas tengah) |

## 5. Spesifikasi Halaman

### 5.1 Home (`/`)

| Bagian | Isi | Mobile | Desktop |
| --- | --- | --- | --- |
| Hero | Eyebrow, H1, lead, 2 CTA, rating + jam buka, gambar utama + kartu favorit + badge oven | Teks dulu, gambar di bawah; kartu favorit menumpuk di bawah gambar | 2 kolom 50/50 |
| Keunggulan | 4 item: pasta rumah, oven batu, bahan harian, pesan dari meja | 2 kolom, ikon di atas teks | 4 kolom horizontal |
| Menu favorit | 4 item `featured` dari `config/menu.php` | 1 kolom | 4 kolom (`lg`) |
| Cerita | 2 paragraf + 3 statistik + link "Kenali kami" | 1 kolom | 2 kolom; gambar utama + gambar inset |
| Pesan dari meja | 3 langkah + mockup HP + CTA "Coba alur pesan" | Teks lalu mockup | 2 kolom di atas latar ink |
| Testimoni | 3 kartu kutipan + rating | 1 kolom | 3 kolom |
| CTA booking | Band terracotta + tombol "Booking sekarang" | Teks lalu tombol | Teks kiri, tombol kanan |
| Jam buka | Ringkasan di footer | List | Kolom footer |

Catatan: seluruh halaman publik sudah memakai `layouts/base` + `partials/site-navbar` / `site-footer`. Partial bersama: `page-head`, `cta-band`, `dish-card`, `team-card`, `team-mini`, `quote-card`.

### 5.2 Menu (`/menu`)

- Header: breadcrumb, eyebrow, H1, lead, dan meta (jumlah menu, jumlah kategori, rentang harga).
- Filter kategori berupa pill **sticky** di bawah header; horizontal scroll di mobile dengan fade di tepi kanan.
- Setiap pill menampilkan jumlah item; pill aktif berlatar ink.
- Grid menu: 1 kolom (mobile), 2 kolom (`sm`), 3 kolom (`lg`).
- Card: gambar 4:3, nama, harga, deskripsi; seluruh card bisa diklik ke detail.
- Catatan pajak 10% + service 5% dan link booking di bawah grid.
- **M3:** label meja dari sesi QR, tombol tambah langsung, dan pencarian (FR-14).

### 5.3 Detail Menu (`/menu/{slug}`)

- Breadcrumb: Beranda / Menu / nama menu.
- Gambar besar 4:3, kategori (eyebrow), nama, deskripsi panjang, harga, badge "Tersedia".
- CTA: "Tambah ke pesanan" (brand) + "Kembali ke menu" (outline).
- Info note: harga belum termasuk pajak 10% + service 5%; pesanan meja lewat QR.
- Section "Coba juga": 3 menu lain (kategori sama diprioritaskan).
- **M3:** qty stepper, catatan per item, dan bottom sheet/modal.

### 5.4 Cart (`/cart`)

- Header: breadcrumb, eyebrow, H1, meta meja + jumlah item.
- Item row: gambar 84px, nama, harga satuan, catatan, qty stepper, total baris, tombol hapus.
- Ringkasan: subtotal, pajak 10%, service 5%, total; sticky di desktop.
- CTA: "Lanjut ke checkout" (brand) + "Tambah menu" (outline).
- Demo interaktif: qty dan hapus menghitung ulang total (JS); jika kosong, empty state tampil dan ringkasan disembunyikan.
- **M3:** data dari server, validasi stok, konfirmasi hapus, sinkron dengan sesi meja.

### 5.5 Checkout (`/checkout`)

| Field | Wajib | Aturan |
| --- | --- | --- |
| Nama | Ya | Maks 100 karakter |
| No. WhatsApp | Ya | 8–20 digit, boleh `+` dan spasi |
| Meja | Otomatis | Dari QR, read-only |
| Waktu kirim | Ya | Sekarang / 15 menit / 30 menit |
| Metode pembayaran | Ya | Bayar di kasir (default); online disabled "Segera" |
| Catatan | Tidak | Maks 500 karakter |

- Ringkasan item + subtotal, pajak 10%, service 5%, total.
- Submit demo: validasi HTML + alert sukses berisi link ke status pesanan.
- **M3:** POST ke server, validasi server-side, redirect ke `/order/{nomor}` + toast.

### 5.6 Status Pesanan (`/status`)

- Header: nomor pesanan, meja, jumlah item, total, badge status.
- Timeline vertikal 5 langkah: diterima → dikonfirmasi → dimasak → disajikan → selesai & bayar.
- Langkah selesai: titik basil + centang; aktif: titik brand + ikon api; menunggu: outline.
- Ringkasan item + total + badge "Belum dibayar".
- CTA: "Panggil kasir" + "Tambah pesanan".
- Demo M1 memakai kode `RST-0524`; format final `ORD-YYMMDD-XXX` dibuat di M3.
- **M3:** route `/order/{nomor}`, polling 5 detik, state error/koneksi, status `cancelled`.

### 5.7 Booking (`/booking`)

| Field | Wajib | Aturan |
| --- | --- | --- |
| Nama lengkap | Ya | Maks 100 |
| No. WhatsApp | Ya | 8–20 digit, boleh `+` dan spasi |
| Tanggal | Ya | ≥ hari ini |
| Jam | Ya | 11.00–21.00, kelipatan 30 menit |
| Jumlah orang | Ya | 1–12 + opsi "Lebih dari 12" |
| Area | Ya | Dalam ruangan / teras / private room |
| Catatan | Tidak | Maks 500 |

- Sidebar: jam buka, kebijakan booking, tombol telepon & WhatsApp.
- Submit demo: validasi HTML + alert sukses, form reset.
- **M2/M3:** simpan `bookings` status `pending`, kode booking, approval kasir/admin.

### 5.8 Halaman Company

| Halaman | Bagian wajib |
| --- | --- |
| About | Page head, story (gambar utama + inset, 3 paragraf, 3 statistik), 3 nilai, dapur terbuka + check list, preview tim mini, CTA booking |
| Service | Page head, 4 kartu layanan, 4 langkah pesan, split grup + gambar, CTA |
| Team | Page head, grid 4 kartu (foto grayscale → warna saat hover, nama, role, bio), kutipan chef, CTA |
| Testimonial | Page head + meta rating, grid 6 quote card, CTA |
| Contact | Page head, 4 kartu kontak, peta embed, form pesan demo, CTA |

### 5.9 Portal Staf (`/login`)

- Layout split-screen tanpa navbar publik: panel kiri gelap berisi foto interior, brand, judul, dan 3 peran (kasir, dapur, admin); panel kanan berisi form.
- Mobile: panel kiri disembunyikan; brand + link "Kembali ke situs" tampil di atas form.
- Form: email, kata sandi, "Ingat saya", link bantuan, tombol "Masuk" (brand).
- Di bawah form: pintasan "Pesan dari meja" untuk tamu.
- Catatan demo: login belum terhubung ke panel; submit menampilkan alert info, bukan autentikasi.
- `/register` dialihkan ke `/login` karena akun staf dibuat admin, bukan pendaftaran publik.
- **M2:** halaman diganti login Filament per panel (`/admin`, `/kasir`, `/kitchen`).

## 6. State Matrix

| Layar | Loading | Empty | Error | Success |
| --- | --- | --- | --- | --- |
| Menu | Skeleton card × 6 | "Menu belum tersedia" | "Gagal memuat menu" + retry | Daftar menu |
| Cart | — | Ilustrasi + "Lihat Menu" | Toast gagal update | Ringkasan + CTA |
| Checkout | Tombol loading | — | Error per field + ringkasan error | Redirect status |
| Status pesanan | Skeleton stepper | — | "Koneksi terputus" + retry | Stepper aktif |
| Booking | Tombol loading | — | Error per field | Halaman kode booking |
| Kitchen | Skeleton kartu | "Belum ada pesanan" | Banner "Gagal sinkron" | Antrean |

## 7. Format & Lokalisasi

| Data | Format | Contoh |
| --- | --- | --- |
| Uang | `Rp` + ribuan titik | `Rp 115.000` |
| Tanggal | `d F Y` (id) | `26 November 2026` |
| Tanggal + jam | `d M Y, H:i` | `26 Nov 2026, 19:30` |
| Jam | `H:i` | `09:00` |
| Nomor pesanan | `ORD-YYMMDD-XXX` | `ORD-261126-007` |

Helper: `Money::rupiah(int $value): string` → `number_format($value, 0, ',', '.')`.

## 8. Aksesibilitas

- Semua input punya `<label>` (boleh visually-hidden) dan `aria-describedby` untuk pesan error.
- Fokus terlihat jelas (`outline: 2px solid var(--brand)`).
- Jangan hanya mengandalkan warna untuk status — sertakan teks/ikon.
- Gambar dekoratif `alt=""`; gambar menu `alt="{nama menu}"`.
- Modal/sheet: fokus masuk ke elemen pertama, `Esc` menutup, fokus kembali ke pemicu.
- Kontras teks minimal 4.5:1.

### 8.1 Aset & performa

- Font **Fraunces**, **Heebo**, dan **Pacifico** di-host sendiri (`resources/fonts`,
  latin subset) dengan `font-display: swap`.
- Bootstrap Icons memakai font subset yang hanya berisi ikon terpakai.
- Gambar menu memakai WebP: ukuran penuh untuk detail, `card-` untuk kartu,
  `thumb-` untuk avatar/thumbnail. Semua gambar non-LCP memakai `loading="lazy"`.
- CSS publik melewati PurgeCSS; hanya komponen Bootstrap yang dipakai yang diimpor.
- Target: Lighthouse mobile Performance/Accessibility ≥ 90 di home dan menu.

## 9. Do / Don't

| Do | Don't |
| --- | --- |
| Tampilkan total di setiap langkah order | Menyembunyikan pajak/service sampai halaman terakhir |
| Disable tombol saat submit | Membiarkan tombol bisa ditekan berkali-kali |
| Gunakan satu komponen `x-menu-card` | Menyalin markup card di 5 tempat |
| Tampilkan "Meja 05" konsisten | Menyebut meja dengan format berbeda-beda |
| Beri umpan balik setelah aksi | Aksi tanpa toast/loading/state |
