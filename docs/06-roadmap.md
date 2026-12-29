# Roadmap & Backlog

| Field | Nilai |
| --- | --- |
| Versi | 0.1 (Draft) |
| Status | Review |
| Referensi | [01-prd.md](01-prd.md) |

## 1. Prinsip

- Satu milestone = satu hasil yang bisa didemokan.
- Jangan mulai milestone berikutnya sebelum **exit criteria** milestone sekarang terpenuhi.
- Fitur di luar MVP tidak dikerjakan, hanya dicatat di backlog Fase 2/3.
- Dokumentasi diperbarui di milestone yang sama, bukan belakangan.

## 2. Ringkasan Milestone

| Milestone | Fokus | Estimasi kasar |
| --- | --- | --- |
| **M0** | Dokumentasi perancangan | 1 sesi |
| **M1** | Design system + redesign semua halaman publik (statis) | 3–5 hari |
| **M2** | Database, model, seeder, panel admin manual (Blade + controller) | 2–3 hari |
| **M3** | Alur order: QR → cart → checkout → kasir → kitchen | 4–6 hari |
| **M4** | Booking meja end-to-end | 1–2 hari |
| **M5** | Polish, QA, performa, persiapan demo/deploy (berikutnya) | 1–2 hari |

> Estimasi hanya untuk perencanaan, bukan komitmen.
> Status implementasi: **M0-M4 selesai**. Milestone berikutnya: **M5**.

## 3. M0 — Dokumentasi

**Scope**
- PRD, sitemap/flow, arsitektur, database, UI spec, roadmap, testing.

**Exit criteria**
- [x] 8 dokumen ada di `docs/`
- [x] Semua keputusan besar tercatat di decision log
- [x] Open questions punya target keputusan

## 4. M1 — Design System & Redesign Publik

**Scope**
- Token warna/tipografi, komponen Blade (`x-button`, `x-menu-card`, `x-qty-stepper`, `x-bottom-nav`, `x-order-summary`, `x-empty-state`, `x-status-stepper`).
- Redesign **semua** halaman publik: home, about, service, team, testimonial, contact, menu, detail menu, cart, checkout, status pesanan, booking, status booking.
- Data masih statis (config/seeder sementara), kecuali alur submit.
- Hapus halaman login/register publik, arahkan ke login staf.
- Responsif 360–1440px, tanpa horizontal scroll.

**Deliverables**
- `resources/views/components/*` + halaman baru.
- Style: Bootstrap + Vite (`resources/sass/app.scss` → `public/build`), token & komponen kustom.
- Dokumentasi UI diperbarui bila ada penyimpangan.

**Progress**
- [x] Design token (`_tokens.scss`, `_components.scss`) + style guide `/styleguide`
- [x] Redesign home (`/`) dengan `layouts/base` + navbar/footer baru
- [x] Redesign menu (`/menu`) + detail menu (`/menu/{slug}`), komponen `partials/dish-card`
- [x] Data menu statis diubah ke konsep trattoria (11 item, 5 kategori, harga rupiah)
- [x] Redesign halaman publik lainnya (about, service, team, testimonial, contact, cart, checkout, booking, status)
- [x] Partial bersama: `page-head`, `cta-band`, `team-card`, `team-mini`, `quote-card`
- [x] Data demo terpusat: `config/team.php`, `config/testimonials.php`, `config/demo-order.php`, `App\Support\DemoOrder`
- [x] Interaksi demo: qty/hapus cart + hitung ulang total, validasi & sukses form (booking, contact, checkout)
- [x] Portal staf `/login` memakai `layouts/base` (split-screen, teks Indonesia); `/register` dialihkan ke `/login`
- [x] Optimasi aset: font self-hosted (latin subset), subset Bootstrap Icons (38 ikon, 4 KB), gambar WebP + varian `card`/`thumb`
- [x] Optimasi build: import Bootstrap per komponen, JS hanya `Collapse` + `Tab`, PurgeCSS untuk CSS publik
- [x] Preload gambar LCP (hero home + kartu menu pertama) + `loading="lazy"`/`decoding="async"` untuk gambar non-LCP
- [x] Konversi partial menjadi komponen Blade (`x-menu-card`, `x-order-summary`, dll.) saat alur order dibangun

**Exit criteria**
- [x] Semua halaman publik bisa dibuka tanpa error (19 feature test)
- [x] Lighthouse mobile Performance/Accessibility ≥ 90 (home 99/100, menu 93/100; A11y 100/100)
- [x] Tidak ada teks USD / bahasa Inggris tersisa di UI
- [x] Review visual disetujui

**Dependensi:** M0 selesai (UI spec & flow jelas).

## 5. M2 — Database & Admin Panel

**Scope**
- Migrasi + model + enum + factory + seeder (kategori, menu, meja, user, settings).
- Database **PostgreSQL 16** sudah aktif (dev `restoran`, test `restoran_test`); tinggal migrasi domain.
- Buat panel admin manual dengan Blade + controller untuk `/admin`: kategori, menu (upload gambar), meja + QR, user, settings, dashboard ringkas.
- Hubungkan halaman publik (home, menu, detail) ke data DB.
- `storage:link`, resize gambar.

**Deliverables**
- Migration, model, seeder, policy dasar.
- `app/Http/Controllers/Admin/*`, `resources/views/admin/*`.
- Halaman publik memakai data nyata.

**Exit criteria**
- [x] `migrate:fresh --seed` menghasilkan data demo lengkap
- [x] Admin bisa CRUD menu & melihat perubahannya di halaman publik
- [x] QR tiap meja bisa diunduh (SVG)
- [x] Feature test: akses panel per role (admin/kasir/kitchen)

**Dependensi:** M1 (komponen UI siap).

## 6. M3 — Alur Order (MVP Inti)

**Scope**
- Sesi meja via QR (`/t/{token}`), middleware `EnsureTableSession`.
- Cart session: tambah, ubah qty, hapus.
- Checkout: validasi, perhitungan pajak/service, nomor pesanan, snapshot harga.
- Halaman status pesanan + endpoint JSON + polling.
- Panel kasir `/kasir`: konfirmasi, tandai lunas, batalkan, selesaikan.
- Halaman `/kitchen` (Blade + controller): papan antrean, mulai, item siap, order siap, polling 5 detik.
- Policy + transisi status + rate limit.

**Deliverables**
- Controller publik, service (`CartService`, `OrderCalculator`, `OrderNumberGenerator`).
- `app/Http/Controllers/Kitchen/OrderController` + `resources/views/kitchen/index.blade.php`.
- Controller + view kasir (`OrderController`, `PaymentController`, `BookingController`).
- Feature test alur order lengkap.

**Exit criteria**
- [x] Alur scan → pesan → konfirmasi → dapur → selesai berjalan tanpa intervensi manual
- [x] Total pesanan benar (unit test perhitungan + feature test)
- [x] Status tamu ter-update ≤ 10 detik
- [x] Pesanan `completed` hanya bisa jika `paid`
- [x] Role tidak bisa mengakses panel yang bukan haknya

**Dependensi:** M2 (data & admin).

## 7. M4 — Booking

**Scope**
- Form booking + validasi (tanggal, jam operasional, jumlah orang).
- Kode booking + halaman status.
- Approve/tolak di panel kasir & admin, assign meja opsional.
- Rate limit & anti-spam dasar.

**Deliverables**
- `Public\BookingController`, `Public\BookingStatusController`, `Kasir\BookingController`.
- View booking publik + panel kasir booking.
- Feature test booking.

**Exit criteria**
- [x] Booking tersimpan `pending` dengan kode unik
- [x] Approve mengubah status & (opsional) meng-assign meja
- [x] Validasi menolak tanggal lampau & jam di luar operasional
- [x] Tamu bisa melihat status dari kode booking

**Dependensi:** M2 (model & panel), M3 (pola controller/policy).

## 8. M5 — Polish & Review

**Progress**
- [x] Fase 1: Navigasi & Layout Staff
- [x] Fase 2: Halaman Baru (Laporan, Riwayat)
- [x] Fase 3: Commit & Push (sudah dilakukan)
- [x] Fase 4: Testing & Review (sudah selesai, 98 test hijau)
- [ ] Fase 5: Keputusan Fase 2 (Payment Gateway)

**Scope**
- Audit responsif (360, 390, 768, 1024, 1440).
- Audit aksesibilitas (label, kontras, keyboard, fokus).
- Optimasi gambar & query (N+1, index).
- Data demo final (menu realistis, foto, teks Indonesia).
- README + dokumentasi deploy.
- Review MVP → putuskan Fase 2.

**Exit criteria**
- [ ] Semua test hijau
- [ ] Tidak ada error 500 / console error pada demo
- [ ] Checklist QA di `07-testing.md` lulus
- [ ] Backlog Fase 2 disepakati

## 9. Backlog (di luar MVP)

| ID | Item | Fase | Catatan |
| --- | --- | --- | --- |
| B-01 | Auth customer + riwayat pesanan | 2 | Breeze/Fortify, merge cart guest → user |
| B-02 | Payment gateway sandbox | 2 | Midtrans/Xendit, webhook, status otomatis |
| B-03 | Promo/voucher | 2 | Kode, min. belanja, masa berlaku |
| B-04 | Notifikasi WhatsApp/email | 2 | Status pesanan & booking |
| B-05 | Cetak struk (print CSS) | 2 | 58mm/80mm |
| B-06 | Laporan penjualan (harian/bulanan) | 2 | Dasar sudah ada di `/admin/laporan`; export CSV tetap backlog |
| B-07 | Estimasi waktu siap | 2 | Berdasarkan antrean |
| B-08 | Delivery/pickup | 3 | Alamat, ongkir, status kurir |
| B-09 | Loyalty & poin | 3 | — |
| B-10 | Multi-outlet | 3 | Butuh tenant scoping |
| B-11 | i18n (EN) | 3 | — |

## 10. Definition of Done

Sebuah item dianggap selesai jika:

- [ ] Perilaku sesuai acceptance criteria di PRD
- [ ] Ada feature test untuk alur bahagia + minimal 1 kasus gagal
- [ ] Validasi server-side dan otorisasi diterapkan
- [ ] Responsif di 360px & 390px, tidak ada horizontal scroll
- [ ] Tidak ada error console / N+1 query baru
- [ ] `vendor/bin/pint` bersih untuk file yang diubah
- [ ] Dokumentasi terkait diperbarui (termasuk decision log bila ada keputusan baru)
- [ ] Sudah direview (self-review minimal: baca diff)

## 11. Risiko Jadwal

| Risiko | Pemicu | Mitigasi |
| --- | --- | --- |
| Redesign M1 melebar | Terlalu banyak detail visual | Kunci design token & komponen dulu, halaman company dikerjakan terakhir |
| Panel admin manual butuh penyesuaian | Aksi order/pembayaran kompleks di controller | Mulai dari CRUD sederhana, aksi order dibuat bertahap |
| Polling tidak stabil | Server lambat / query berat | Query ringan + index + interval 5 detik |
| Data uang salah | Perhitungan di banyak tempat | Satu `OrderCalculator`, unit test |
| Scope creep | Ide fitur baru saat coding | Catat ke backlog, jangan dikerjakan |

## 12. M6 — Billing Meja & Payment Gateway

**Scope**
- Sesi meja, tagihan per meja, pembayaran split, aturan order siap, modal notifikasi, Midtrans QRIS sandbox dengan webhook.

**Deliverables**
- Services `BillService`, `TableSessionService`, `PaymentGateway` (Midtrans, rencana).
- `Public\BillController`; view `kasir/bills`, `pages/bill`, modal `order-status`; feature test billing dan webhook.

**Exit criteria**
- [x] Pesanan beberapa kali dalam satu sesi tergabung dalam satu tagihan
- [x] Pembayaran split tunai/kartu/QRIS dengan kembalian hanya untuk tunai
- [x] Pembayaran ditolak sebelum semua order ready
- [x] Meja hanya bisa ditutup setelah tagihan lunas
- [ ] Pembayaran QRIS Midtrans sandbox tercatat via webhook
- [ ] Webhook menolak signature tidak valid

**Dependensi:** M3 (pola controller), M4 (booking), M5 (panel staf).
