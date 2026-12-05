# Dokumentasi Restoran

Kumpulan dokumen perancangan produk dan teknis untuk aplikasi restoran (dine-in QR ordering).
Dokumen ini adalah **sumber kebenaran** untuk scope, keputusan, dan progres.

- Versi: **0.1 (Draft)**
- Terakhir diperbarui: 2026-11-28
- Status project: M1 - redesign seluruh halaman publik selesai; menunggu review visual final sebelum M2

## Daftar Dokumen

| No | Dokumen | Isi | Status |
| --- | --- | --- | --- |
| 00 | [Index](00-index.md) | Daftar dokumen, decision log, cara maintain | Draft |
| 01 | [PRD](01-prd.md) | Visi, persona, user story, requirement, aturan bisnis, metrik | Draft |
| 02 | [Sitemap & Flow](02-sitemap-flow.md) | Peta halaman, route, alur tiap peran | Draft |
| 03 | [Arsitektur](03-arsitektur.md) | Stack, modul, panel, keamanan, keputusan teknis | Draft |
| 04 | [Database](04-database.md) | ERD, spesifikasi tabel, seeder | Draft |
| 05 | [UI Spec](05-ui-spec.md) | Design token, komponen, spesifikasi per halaman | Draft |
| 06 | [Roadmap](06-roadmap.md) | Milestone, backlog, Definition of Done | Draft |
| 07 | [Testing](07-testing.md) | Strategi test, matriks test, QA checklist | Draft |

## Urutan Baca

1. **PRD** — apa yang dibangun dan untuk siapa.
2. **Sitemap & Flow** — bagaimana user bergerak di dalam aplikasi.
3. **Arsitektur** + **Database** — bagaimana dibangun.
4. **UI Spec** — bagaimana tampilannya.
5. **Roadmap** — kapan dan dalam urutan apa dikerjakan.
6. **Testing** — bagaimana dinyatakan selesai.

## Cara Maintain

- Setiap perubahan scope **wajib** mengubah `01-prd.md` lebih dulu, baru dokumen lain.
- Ubah kolom `Status` di tabel atas: `Draft` → `Review` → `Approved` → `Implemented`.
- Setiap milestone selesai: centang checklist di `06-roadmap.md` dan perbarui "Terakhir diperbarui".
- Keputusan teknis/produk baru dicatat di **Decision Log** di bawah, bukan hanya di chat.
- Jangan menulis requirement yang tidak bisa diuji. Kalau tidak bisa dibuat acceptance criteria, itu belum requirement.

## Decision Log

| Tanggal | Keputusan | Alasan |
| --- | --- | --- |
| 2026-11-26 | Konversi template HTML "Restoran" ke Laravel 12 + Blade + Vite/Bootstrap 5 | Fondasi project; template statis tidak bisa dikembangkan |
| 2026-11-26 | Fokus **dine-in / offline di toko**, bukan delivery/pickup | Ingin alur yang realistis dan bisa didemokan end-to-end |
| 2026-11-26 | Pemesanan lewat **QR per meja (self-order)** | Tidak perlu login customer, cocok untuk demo |
| 2026-11-26 | **Filament** untuk back-office (admin & kasir) | CRUD cepat, tetap bisa dikustomisasi |
| 2026-11-26 | **3 panel Filament**: `/admin`, `/kasir`, `/kitchen` (kitchen berupa custom page) | Auth, login, dan tampilan staf seragam; lebih sedikit kode plumbing |
| 2026-11-26 | Pembayaran **offline/manual** oleh kasir di MVP; payment gateway ditunda | Fokus menyelesaikan alur dulu, gateway di-review setelah MVP |
| 2026-11-26 | Booking meja: **form permintaan + approve** kasir/admin | Paling cepat, tidak perlu algoritma ketersediaan slot |
| 2026-11-26 | Pajak **10%** + service **5%** dari subtotal | Umum di restoran Indonesia, melatih perhitungan uang |
| 2026-11-26 | **Redesign semua halaman publik**, mobile-first, tetap Bootstrap | Kualitas visual penting untuk portfolio |
| 2026-11-26 | Bahasa **Indonesia**, mata uang **Rupiah**, tanggal format Indonesia | Target pengguna lokal |
| 2026-11-26 | Auth customer ditunda; halaman login publik diarahkan ke login staff | Customer memesan tanpa akun; login hanya untuk staf |
| 2026-11-26 | Konsep: **trattoria Italia modern, mid-range** | Menentukan menu, copy, foto, dan tipografi; cocok dengan aset foto yang tersedia |
| 2026-11-26 | Palet **G3 Modern Trattoria** — canvas `#FAF7F2`, ink `#1C1917`, CTA terracotta `#C2410C`, gold `#CA8A04`, basil `#15803D` | Hangat dan tidak generik; kontras aman (putih di terracotta 5,2:1) |
| 2026-11-26 | Font judul **Fraunces**, isi Heebo, aksen Pacifico | Fraunces memberi karakter editorial yang tidak kaku |
| 2026-11-26 | Nama brand **ditunda**; UI memakai placeholder "Restoran" | Fokus ke sistem visual dulu, nama menyusul |
| 2026-11-26 | Style guide diimplementasikan di `/styleguide` (local only) | Sumber acuan visual sebelum redesign semua halaman publik |
| 2026-11-28 | Database memakai **PostgreSQL 16**, bukan MySQL/SQLite | Ingin pengalaman langsung dengan PostgreSQL; `pdo_pgsql` sudah tersedia |
| 2026-11-28 | Database test terpisah: `restoran_test` | Agar test tidak menyentuh data demo di `restoran` |
| 2026-11-28 | Konten publik M1 memakai config statis terpusat (`menu`, `team`, `testimonials`, `demo-order`) + partial Blade | Cepat diiterasi, tetapi strukturnya sudah mendekati model DB; tinggal diganti query di M2 |
| 2026-11-28 | Cart, checkout, dan status memakai satu **demo order** (`App\Support\DemoOrder`) | Angka subtotal/pajak/service/total konsisten di tiga halaman; memudahkan penggantian ke order nyata |
| 2026-11-28 | Form booking/contact/checkout memakai validasi HTML + sukses demo (JS), belum menyimpan data | M1 fokus visual & alur; persistensi masuk M2/M3/M4 |
| 2026-11-28 | Foto tim ditampilkan **grayscale**, berwarna saat hover | Menyatukan latar foto stok yang berbeda dan memberi kesan editorial |
| 2026-11-28 | `/login` menjadi **pratinjau portal staf**; `/register` dialihkan ke `/login` | Akun staf dibuat admin, bukan pendaftaran publik; autentikasi asli menyusul bersama Filament di M2 |
| 2026-12-04 | Font **self-hosted** (latin subset) + Bootstrap Icons di-subset ke ikon yang dipakai | Menghapus render-blocking request ke Google Fonts/CDN; ikon turun dari 127 KB ke 4 KB |
| 2026-12-04 | Gambar publik memakai **WebP** + varian `card-`/`thumb-` | Transfer gambar lebih kecil dan sesuai ukuran tampil; JPG asli tetap disimpan sebagai sumber |
| 2026-12-04 | CSS publik memakai **PurgeCSS** + import Bootstrap per komponen; JS hanya `Collapse` + `Tab` | CSS 193 KB → 66 KB, JS 143 KB → 23 KB; Lighthouse mobile home 99, menu 93 |
