# PRD — Nonna Trattoria (Dine-in QR Ordering)

| Field | Nilai |
| --- | --- |
| Versi | 0.2 (Draft) |
| Tanggal | 2026-12-29 |
| Pemilik | Pemilik project |
| Status | Approved |
| Platform | Web (mobile-first), panel admin desktop-first |

## 1. Ringkasan

Nonna Trattoria adalah aplikasi web untuk restoran dine-in. Tamu memindai QR di meja, memilih menu, dan mengirim pesanan tanpa membuat akun. Pesanan masuk ke kasir untuk dikonfirmasi dan dibayar di tempat, sementara dapur melihat antrean dan menandai pesanan siap. Admin mengelola menu, meja, dan staf dari satu panel.

Project ini dibuat sebagai **portfolio / demo produk** yang terasa seperti aplikasi nyata: alur lengkap, data contoh, tampilan rapi, dan bisa dijalankan lokal.

Konsep: trattoria Italia modern, mid-range. Harga antara Rp 45.000–145.000 per item.

### 1.1 Konteks Produk

| Aspek | Nilai |
| --- | --- |
| Jenis restoran | Trattoria Italia modern |
| Positioning harga | Mid-range, Rp 45.000–145.000 per item |
| Suasana | Hangat, akrab, rapi — bukan fine dining, bukan fast food |
| Nama brand | Nonna Trattoria |
| Fokus menu | Antipasti, pasta, pizza, secondi, dolci |
| Bahasa | Indonesia, dengan istilah menu Italia |

## 2. Latar Belakang & Masalah

Di restoran, pemesanan manual (panggil pelayan, catat di kertas) menyebabkan:

- Pesanan tidak tercatat rapi dan rawan salah.
- Dapur tidak punya antrean terpusat.
- Rekap penjualan harus dihitung ulang.
- Tamu menunggu lama hanya untuk memesan atau meminta bill.

Aplikasi ini menjawab itu dengan self-order lewat QR per meja, satu sumber data pesanan, dan layar dapur yang selalu ter-update.

## 3. Tujuan & Non-Tujuan

### Tujuan (MVP)

1. Tamu bisa menyelesaikan pesanan dari meja tanpa login, < 3 menit.
2. Kasir punya satu daftar pesanan masuk dan bisa menandai lunas.
3. Dapur punya antrean pesanan yang ter-update otomatis.
4. Admin bisa mengubah menu, harga, ketersediaan, dan meja tanpa menyentuh kode.
5. Tampilan publik konsisten, mobile-first, dan layak dipakai di portfolio.

### Non-Tujuan (MVP)

- Delivery / pickup / kurir.
- **Pembayaran online (payment gateway)** — direncanakan Fase 2 (M6), bukan MVP.
- Akun & riwayat pesanan customer.
- Multi-outlet / multi-tenant.
- Program loyalitas, voucher, dan promo.
- Aplikasi mobile native.

## 4. Persona

| Persona | Deskripsi | Kebutuhan utama | Frekuensi pakai |
|---------|-----------|-----------------|-----------------|
| **Tamu (Customer)** | Pengunjung yang duduk di meja, memesan dari HP | Menu jelas, cepat, tidak perlu daftar akun, tahu status pesanan | 1–2× per kunjungan |
| **Kasir** | Staf depan yang menerima pesanan & pembayaran | Daftar pesanan real-time, konfirmasi cepat, tandai lunas, kelola booking | Sepanjang jam buka |
| **Kitchen** | Staf dapur | Antrean pesanan yang mudah dibaca dari layar, tandai siap | Sepanjang jam buka |
| **Admin** | Pemilik/manajer | Kelola menu & harga, meja & QR, staf, lihat ringkasan harian | Harian/mingguan |

## 5. Alur Utama (ringkas)

Detail alur dan diagram ada di [02-sitemap-flow.md](02-sitemap-flow.md).

1. **Pesan di meja:** scan QR → menu → cart → checkout (nama opsional, catatan) → pesanan `pending`.
2. **Kasir:** lihat pesanan → `confirmed` → setelah tamu bayar, tandai `paid` → pesanan lanjut ke dapur.
3. **Dapur:** lihat antrean → `preparing` → tandai item/order `ready`.
4. **Selesai:** kasir menandai `completed`.
5. **Booking:** tamu isi form → status `pending` → kasir/admin approve → `confirmed`.

## 6. User Stories & Acceptance Criteria

Format acceptance criteria: **Given** kondisi, **When** aksi, **Then** hasil.

### 6.1 Tamu (Customer)

| ID | User story | Acceptance criteria |
|----|------------|---------------------|
| US-01 | Sebagai tamu, saya scan QR di meja dan langsung melihat menu | **Given** QR valid untuk meja 5, **When** dibuka, **Then** sesi meja 5 aktif dan halaman menu tampil dengan label "Meja 5" |
| US-02 | Sebagai tamu, saya bisa melihat menu per kategori | **Given** ada 3 kategori aktif, **When** membuka menu, **Then** kategori tampil sebagai chip/tab dan item terfilter sesuai kategori |
| US-03 | Sebagai tamu, saya bisa menambah menu ke cart | **Given** menu tersedia, **When** menekan "Tambah", **Then** cart bertambah 1 dan total diperbarui tanpa reload |
| US-04 | Sebagai tamu, saya bisa mengubah jumlah dan menghapus item | **Given** cart berisi 2 item, **When** menekan +/− atau hapus, **Then** jumlah dan total berubah; cart kosong menampilkan empty state |
| US-05 | Sebagai tamu, saya bisa checkout tanpa akun | **Given** cart tidak kosong, **When** mengisi nama (opsional) dan menekan "Kirim Pesanan", **Then** pesanan dibuat dengan nomor unik dan status `pending` |
| US-06 | Sebagai tamu, saya bisa melihat rincian biaya sebelum memesan | **Given** subtotal Rp100.000, **When** melihat ringkasan, **Then** tampil pajak 10% (Rp10.000), service 5% (Rp5.000), total Rp115.000 |
| US-07 | Sebagai tamu, saya bisa memantau status pesanan | **Given** pesanan `pending`, **When** kasir mengubah status, **Then** halaman status ikut berubah dalam ≤ 10 detik tanpa reload manual |
| US-08 | Sebagai tamu, saya bisa mengajukan booking meja | **Given** form booking, **When** mengisi nama, telepon, tanggal, jam, jumlah orang, **Then** booking tersimpan `pending` dan mendapat kode booking |
| US-09 | Sebagai tamu, saya bisa melihat status booking | **Given** kode booking, **When** dibuka, **Then** status (`pending`/`confirmed`/`cancelled`) tampil |
| US-10 | Sebagai tamu, saya bisa menambahkan pesanan tambahan di sesi yang sama | **Given** sesi meja aktif dan sudah ada 1 pesanan, **When** memesan lagi, **Then** pesanan baru tercatat terpisah dengan nomor baru |

### 6.2 Kasir

| ID | User story | Acceptance criteria |
|----|------------|---------------------|
| US-11 | Sebagai kasir, saya melihat pesanan baru masuk | **Given** pesanan `pending`, **When** membuka panel kasir, **Then** pesanan muncul paling atas dengan meja, nama, dan total |
| US-12 | Sebagai kasir, saya mengonfirmasi pesanan | **Given** pesanan `pending`, **When** menekan "Konfirmasi", **Then** status `confirmed` dan muncul di antrean dapur |
| US-13 | Sebagai kasir, saya mencatat pembayaran | **Given** pesanan `confirmed`, **When** memilih metode (tunai/kartu/QRIS) dan menekan "Tandai Lunas", **Then** `payment_status = paid`, `paid_at` terisi, dan tercatat di tabel pembayaran |
| US-14 | Sebagai kasir, saya membatalkan pesanan | **Given** pesanan belum `completed`, **When** menekan "Batalkan" dan mengisi alasan, **Then** status `cancelled` dan alasan tersimpan |
| US-15 | Sebagai kasir, saya menyelesaikan pesanan | **Given** pesanan `ready` dan lunas, **When** menekan "Selesaikan", **Then** status `completed` dan meja kembali `available` |
| US-16 | Sebagai kasir, saya menyetujui booking | **Given** booking `pending`, **When** menekan "Approve", **Then** status `confirmed` dan meja (opsional) ter-assign |

### 6.3 Kitchen

| ID | User story | Acceptance criteria |
|----|------------|---------------------|
| US-17 | Sebagai kitchen, saya melihat antrean pesanan | **Given** ada pesanan `confirmed`, **When** membuka layar dapur, **Then** pesanan muncul dengan item, jumlah, catatan, dan meja |
| US-18 | Sebagai kitchen, saya menandai pesanan mulai diproses | **Given** pesanan `confirmed`, **When** menekan "Mulai", **Then** status `preparing` |
| US-19 | Sebagai kitchen, saya menandai item siap | **Given** item `pending`, **When** menekan "Siap", **Then** item `ready`; jika semua item siap, pesanan `ready` |
| US-20 | Sebagai kitchen, antrean ter-update otomatis | **Given** layar dapur terbuka, **When** kasir mengonfirmasi pesanan baru, **Then** pesanan muncul ≤ 10 detik tanpa reload manual |

### 6.4 Admin

| ID | User story | Acceptance criteria |
|----|------------|---------------------|
| US-21 | Sebagai admin, saya mengelola kategori | **Given** panel admin, **When** tambah/ubah/hapus kategori, **Then** perubahan langsung terlihat di menu publik |
| US-22 | Sebagai admin, saya mengelola menu & gambar | **Given** form menu, **When** mengisi nama, harga, kategori, gambar, ketersediaan, **Then** data tersimpan dan tampil di menu publik |
| US-23 | Sebagai admin, saya menonaktifkan menu habis | **Given** menu aktif, **When** menonaktifkan ketersediaan, **Then** menu tampil "Habis" dan tidak bisa ditambahkan ke cart |
| US-24 | Sebagai admin, saya mengelola meja & QR | **Given** panel meja, **When** menambah meja, **Then** QR unik dibuat dan bisa diunduh/dicetak |
| US-25 | Sebagai admin, saya mengelola staf | **Given** panel user, **When** menambah staf dengan role kasir/kitchen, **Then** staf bisa login ke panel sesuai role |
| US-26 | Sebagai admin, saya melihat ringkasan harian | **Given** ada transaksi hari ini, **When** membuka dashboard, **Then** tampil jumlah pesanan, omzet lunas, dan meja terpakai |

## 7. Functional Requirements (MoSCoW)

| ID | Requirement | Prioritas | Terkait |
|----|-------------|-----------|---------|
| FR-01 | Sesi meja via token QR unik | Must | US-01, US-10 |
| FR-02 | Katalog menu dari database (kategori, harga, gambar, ketersediaan) | Must | US-02, US-23 |
| FR-03 | Cart berbasis session | Must | US-03, US-04 |
| FR-04 | Checkout tanpa login + validasi | Must | US-05 |
| FR-05 | Perhitungan pajak 10% + service 5% | Must | US-06 |
| FR-06 | Nomor pesanan unik & halaman status | Must | US-05, US-07 |
| FR-07 | Siklus status pesanan + audit (siapa, kapan) | Must | US-12, US-14, US-15 |
| FR-08 | Pencatatan pembayaran terpisah dari status pesanan | Must | US-13 |
| FR-09 | S Kitchen display dengan polling | Must | US-17–US-20 |
| FR-10 | Booking meja: form, approve, tolak | Must | US-08, US-09, US-16 |
| FR-11 | Admin CRUD kategori, menu, meja+QR, user | Must | US-21–US-25 |
| FR-12 | Dashboard ringkasan harian | Must | US-26 |
| FR-13 | Responsif mobile-first untuk semua halaman publik | Must | US-01–US-10 |
| FR-14 | Pencarian & filter menu | Should | — |
| FR-15 | Cetak struk (print stylesheet) | Should | — |
| FR-16 | Estimasi waktu siap | Should | — |
| FR-17 | Riwayat pesanan per sesi meja | Should | US-10 |
| FR-18 | Notifikasi WhatsApp/email | Could | — |
| FR-19 | Voucher/promo | Could | — |
| FR-20 | Payment gateway (sandbox) | Won't (MVP) | Fase 2 |
| FR-21 | Auth & riwayat customer | Won't (MVP) | Fase 2 |
| FR-22 | Delivery/pickup | Won't (MVP) | Fase 3 |

## 8. Aturan Bisnis

| ID | Aturan |
|----|--------|
| BR-01 | Satu QR = satu meja. Token QR tidak menebak nomor meja (pakai UUID). |
| BR-02 | Satu sesi meja boleh membuat banyak pesanan; tiap pesanan punya nomor sendiri. |
| BR-03 | Pajak = 10% × subtotal, service = 5% × subtotal, dibulatkan ke rupiah terdekat. Total = subtotal + pajak + service. |
| BR-04 | Harga item disalin (snapshot) ke `order_items` saat checkout, sehingga perubahan harga menu tidak mengubah histori. |
| BR-05 | Nomor pesanan format `ORD-YYMMDD-XXX` (urut per hari). |
| BR-06 | Status pesanan hanya maju: `pending → confirmed → preparing → ready → completed`. `cancelled` hanya dari kasir/admin dan hanya sebelum `completed`. |
| BR-07 | Pembayaran dipisah: status pesanan tidak otomatis berarti lunas. Pesanan hanya bisa `completed` jika `payment_status = paid`. |
| BR-08 | Menu `is_available = false` tidak bisa masuk cart dan ditandai "Habis" di UI. |
| BR-09 | Booking: tanggal ≥ hari ini, jam dalam jam operasional (09:00–21:00), jumlah orang 1–20. |
| BR-10 | Booking `confirmed` boleh tanpa meja; meja bisa di-assign saat approve. |
| BR-11 | Meja berubah `occupied` saat pesanan pertama dibuat dan kembali `available` saat semua pesanan sesi selesai/dibatalkan. |
| BR-12 | Hanya user dengan role sesuai yang bisa mengakses panel masing-masing. |

## 9. Non-Functional Requirements

| Aspek | Target |
|-------|--------|
| Responsif | 360px–1440px, tanpa horizontal scroll; target utama 390×844 |
| Performa | LCP < 2,5 detik di 4G lambat; halaman menu < 300 KB gambar awal (lazy load sisanya) |
| Aksesibilitas | Kontras AA, target sentuh ≥ 44px, navigasi keyboard di form, label input eksplisit |
| Keamanan | CSRF di semua form, validasi server-side, otorisasi per role, rate limit checkout & booking, akses status pesanan pakai token |
| Reliabilitas | Status pesanan konsisten; transisi status dalam DB transaction |
| Maintainability | Enum untuk status, service class untuk perhitungan & nomor pesanan, feature test untuk alur kritis |
| Data demo | Seeder siap pakai: 3 kategori, 8–12 menu, 6 meja, 4 user staf |

## 10. Metrik Sukses (Demo)

| Metrik | Target |
|--------|--------|
| Waktu menyelesaikan pesanan (scan → kirim) | ≤ 3 menit |
| Jumlah langkah dari menu ke checkout | ≤ 4 tap |
| Lighthouse mobile (Performance/Accessibility/Best Practices) | ≥ 90 |
| Alur kritis punya feature test | 100% (lihat 07-testing) |
| Error 500 pada demo | 0 |

## 11. Asumsi

- Restoran single outlet, satu zona waktu (Asia/Jakarta).
- Perangkat tamu punya browser modern (Chrome/Safari 2 tahun terakhir).
- Pembayaran dilakukan di kasir; tidak ada integrasi mesin EDC.
- Tidak ada manajemen stok bahan baku.
- Data menu dan gambar disediakan admin; gambar statis demo boleh dipakai.

## 12. Risiko

| Risiko | Dampak | Mitigasi |
|--------|--------|----------|
| Redesign semua halaman memakan waktu | MVP mundur | Kerjakan design system dulu, lalu halaman per halaman; company pages boleh menyusul |
| Polling membebani server | Status lambat/berat | Interval 5–10 detik, query ringan, batasi payload JSON |
| Scope melebar ke delivery/gateway | MVP tidak selesai | Semua di luar MVP masuk backlog Fase 2/3 |
| Data uang tidak konsisten | Total salah | Simpan integer rupiah, hitung di service, unit test perhitungan |
| QR disalahgunakan (pesan dari luar) | Pesanan palsu | Token acak per meja, rate limit, kasir tetap mengonfirmasi |

## 13. Open Questions

| # | Pertanyaan | Dampak | Target keputusan |
|---|------------|--------|----------------|
| OQ-01 | Payment gateway: Midtrans atau Xendit? | Fase 2 | Midtrans dipilih (sandbox) |
| OQ-02 | Nama brand final | UI & domain | **Selesai — Nonna Trattoria** |
| OQ-03 | Perlu cetak struk fisik? | FR-15 | M3 |
| OQ-04 | Target deploy (shared hosting / VPS / hanya lokal)? | Infrastruktur | Sebelum M5 |
| OQ-05 | Update status: polling atau SSE/Reverb? | Arsitektur | M3 (default: polling) |
| OQ-06 | Perlu tampilan bahasa Inggris? | i18n | Fase 2 |

## 14. Glosarium

| Istilah | Arti |
|---------|------|
| Sesi meja | Konteks meja yang aktif di browser tamu setelah scan QR |
| Pesanan / order | Satu transaksi berisi satu atau lebih item |
| Item | Satu baris menu dalam pesanan (snapshot harga) |
| Kitchen display | Layar antrean untuk dapur |
| Snapshot harga | Salinan harga saat transaksi agar histori tidak berubah |
| Paid | Pembayaran sudah diterima kasir |
