# Alur Pembayaran Meja

Dokumen ini menjelaskan alur sesi meja, tagihan, dan pembayaran yang sudah berjalan di aplikasi, serta rencana integrasi payment gateway Midtrans yang belum diimplementasikan.

## 1. Ringkasan

- **Sesi meja** (`table_sessions`) adalah satu kunjungan aktif pada satu meja. Satu meja hanya boleh memiliki satu sesi aktif. Sesi dibuka saat tamu mulai memesan dan ditutup oleh kasir setelah tagihan selesai.
- **Tagihan** (`bills`) adalah satu tagihan per sesi meja. Tagihan menggabungkan seluruh order aktif dalam sesi yang sama, lalu dihitung subtotal, pajak, service, dan totalnya.
- **Pembayaran** dicatat pada tabel `payments`. Pembayaran level meja terhubung ke `bill_id` dan boleh dipecah ke beberapa metode. Order lama yang tidak memiliki sesi meja (`table_session_id = null`) tetap dibayar per order melalui `order_id`.
- Pembayaran manual yang tersedia saat ini adalah **tunai (`cash`)**, **kartu (`card`)**, dan **QRIS manual (`qris`)** yang dicatat kasir. Metode **gateway** masih berupa rencana.

Route utama yang sudah ada:

| Route | Kegunaan |
| --- | --- |
| `GET /bill/{token}` (`bill.show`) | Halaman tagihan tamu |
| `GET /bill/{token}/status` (`bill.status`) | Polling status tagihan tamu |
| `POST /order/{number}/bill` (`order.bill`) | Tamu meminta tagihan dari halaman status pesanan |
| `GET /kasir/tagihan` (`kasir.bills.index`) | Daftar tagihan meja di kasir |
| `GET /kasir/tagihan/{bill}` (`kasir.bills.show`) | Detail tagihan dan form pembayaran |
| `POST /kasir/tagihan/{bill}/pay` (`kasir.bills.pay`) | Mencatat pembayaran tagihan meja |
| `POST /kasir/tagihan/{bill}/close` (`kasir.bills.close`) | Menutup sesi meja |

## 2. Status dan Kolom Penting

### 2.1 Sesi meja (`table_sessions`)

Kolom penting: `restaurant_table_id`, `status`, `opened_at`, `closed_at`, `closed_by`.

| Status | Arti |
| --- | --- |
| `open` | Sesi aktif; tamu masih bisa memesan selama belum ada tagihan yang diminta |
| `closed` | Sesi ditutup; meja kembali `available` dan tamu harus scan QR lagi untuk memesan |

Nilai `open`/`closed` tersedia di `App\Enums\TableSessionStatus`. Sesi dianggap aktif jika `status = open` dan `closed_at` masih `null`.

### 2.2 Tagihan (`bills`)

Kolom penting: `table_session_id` (unik), `access_token` (UUID), `status`, `subtotal`, `tax_rate`, `service_rate`, `tax`, `service`, `total`, `requested_at`, `paid_at`, `voided_at`, `void_reason`.

| Status | Arti |
| --- | --- |
| `requested` | Tagihan sudah diminta dan menunggu pembayaran |
| `paid` | Tagihan sudah lunas |
| `void` | Status pembatalan tagihan tersedia di skema/enum, tetapi belum ada aksi void di aplikasi |

### 2.3 Order (`orders`)

Kolom penting: `table_id`, `table_session_id` (nullable), `number`, `status`, `payment_status`, `subtotal`, `tax`, `service`, `total`, `confirmed_at`, `completed_at`, `cancelled_at`.

| Status order | Arti |
| --- | --- |
| `pending` | Order baru masuk dan menunggu konfirmasi kasir |
| `confirmed` | Order dikonfirmasi kasir dan masuk antrean dapur |
| `preparing` | Dapur sedang memproses order |
| `ready` | Semua item/order sudah siap |
| `completed` | Order selesai |
| `cancelled` | Order dibatalkan |

`payment_status` pada order bernilai `unpaid` atau `paid`. Order dengan `table_session_id` terisi mengikuti pembayaran tagihan meja; order lama dengan `table_session_id = null` tetap per order.

### 2.4 Pembayaran (`payments`)

Kolom penting: `order_id` (nullable), `bill_id` (nullable), `method`, `amount`, `tendered_amount`, `change_amount`, `status`, `reference`, `received_by`, `paid_at`.

Metode pembayaran:

| Method | Status implementasi |
| --- | --- |
| `cash` | Sudah berjalan (pembayaran manual kasir) |
| `card` | Sudah berjalan (pembayaran manual kasir, wajib referensi) |
| `qris` | Sudah berjalan (pembayaran manual kasir, wajib referensi) |
| `gateway` | Tersedia di enum `PaymentMethod`, tetapi belum diimplementasikan di alur pembayaran |

Status pembayaran yang digunakan/direncanakan: `pending`, `paid`, `failed`, `expired`, `refunded`. Saat ini pembayaran manual yang berhasil dicatat dengan status `paid`. Nilai `pending`, `failed`, dan `expired` disiapkan untuk alur payment gateway; `refunded` belum memiliki alur otomatis.

## 3. Alur per Peran

| Peran | Langkah | Status order | Status tagihan | Status pembayaran |
| --- | --- | --- | --- | --- |
| **Tamu** | Scan QR meja dan checkout order | `pending`, `payment_status = unpaid` | Belum ada tagihan | Belum ada payment |
| **Tamu** | Memantau status; dapur memproses dan menyiapkan order | `confirmed` → `preparing` → `ready` | Belum ada tagihan | Belum ada payment |
| **Tamu** | Menekan **Minta Tagihan** setelah semua order siap | Order tetap `ready`/`completed`/`cancelled` | `requested` | Belum ada payment |
| **Tamu** | Membayar ke kasir (atau memakai gateway pada rencana M6) | Order pada tagihan menjadi `payment_status = paid` | `paid` setelah pembayaran lengkap | Payment manual `paid`; gateway direncanakan `pending` → `paid` |
| **Tamu** | Melihat tagihan dan menerima notifikasi | `ready` dapat berubah menjadi `completed` saat meja ditutup | `paid` | Payment tetap `paid` |
| **Kasir** | Mengonfirmasi order baru | `pending` → `confirmed` | Tidak berubah | Tidak berubah |
| **Kasir** | Membatalkan order sebelum masuk tagihan | `pending`/`confirmed` → `cancelled` | Tidak berubah | Tidak berubah |
| **Kasir** | Mencatat pembayaran tagihan setelah semua order siap | Order dalam tagihan tetap `ready`/`completed`/`cancelled`; `payment_status` menjadi `paid` | `requested` → `paid` | Satu atau beberapa baris payment manual berstatus `paid` |
| **Kasir** | Menutup meja setelah tagihan lunas dan semua order siap | Order `ready` → `completed` | Tetap `paid` | Tetap `paid` |
| **Kasir** | Membayar order lama tanpa sesi meja (legacy) | Order legacy `confirmed`/`preparing`/`ready` dan `unpaid` → `payment_status = paid` | Tidak ada tagihan | Satu payment per order dengan `order_id` terisi, metode `cash`, status `paid` |
| **Dapur** | Melihat antrean order terkonfirmasi dan menekan mulai | `confirmed` → `preparing` | Tidak berubah | Tidak berubah |
| **Dapur** | Menandai item/order siap | `preparing` → `ready` setelah semua item siap | Tidak berubah | Tidak berubah |

Catatan alur:

- Tagihan meja dapat diminta oleh tamu melalui halaman status pesanan atau dibuat dari layanan tagihan saat semua order sesi sudah siap.
- Setelah tagihan diminta atau dibayar, tamu tidak dapat menambah order baru pada sesi tersebut; middleware mengarahkan tamu ke halaman tagihan.
- Penutupan meja dilakukan kasir melalui tombol **Tutup Meja** pada detail tagihan. Kasir tidak menyelesaikan order sesi satu per satu.

## 4. Aturan Bisnis Wajib

| Kode | Aturan | Perilaku saat ini |
| --- | --- | --- |
| **BUG 7** | Pembayaran hanya dapat dicatat saat semua order pada tagihan sudah `ready` atau `completed`. | `BillService::pay()` menolak pembayaran jika masih ada order tagihan yang belum `ready`/`completed`/`cancelled`. |
| **BUG 8** | Permintaan tagihan diblokir jika masih ada order yang belum siap. | `BillService::request()` menolak jika masih ada order sesi yang belum `ready`/`completed`/`cancelled`; tombol **Minta Tagihan** juga tidak ditampilkan. |
| — | Order sesi tidak bisa dibayar per order; order legacy (`table_session_id = null`) tetap per order. | `Kasir\OrderController::pay()` menolak order dengan `table_session_id` terisi dan mengarahkan ke tagihan meja. Order legacy tetap memakai pembayaran per order. |
| — | Order yang sudah masuk tagihan tidak bisa dibatalkan dari kasir. | `Kasir\OrderController::cancel()` menolak pembatalan jika order sesi sudah terhubung ke tagihan berstatus `requested` atau `paid`. |
| **BUG 6** | Referensi wajib untuk pembayaran `card` dan `qris`. | `BillService::pay()` dan validasi kasir mewajibkan referensi untuk `card`/`qris`; validasi saat ini membatasi referensi maksimal 64 karakter. Untuk `cash`, referensi dikosongkan. |
| — | Kembalian hanya berlaku untuk tunai; `amount` adalah nominal yang diterapkan ke tagihan. | Pada `cash`, `tendered_amount` adalah uang diterima dan `change_amount = tendered_amount - amount`. Untuk non-tunai, `tendered_amount` dan `change_amount` bernilai `null`. |
| — | Total semua pembayaran harus sama dengan total tagihan. | `BillService::pay()` menjumlahkan `amount` seluruh baris pembayaran dan menolak jika hasilnya tidak sama dengan `bills.total`. Pembayaran split dicatat sebagai beberapa baris dalam satu transaksi. |
| — | Meja hanya dapat ditutup jika tagihan sudah `paid` dan tidak ada order yang belum `ready`/`completed`/`cancelled`. | `BillService::close()` memeriksa status tagihan dan seluruh order sesi. Order `ready` diubah menjadi `completed`, sesi menjadi `closed`, dan meja menjadi `available`. |
| — | Tidak ada force-close atau void admin untuk saat ini. | Tidak ada route/aksi force-close atau void. Status `void` hanya tersedia di enum/skema dan belum dipakai UI. |

## 5. Halaman Keranjang dan Pergantian Sesi

- Saat sesi yang tercatat di session aplikasi (`cart_session_id`) sudah ditutup, middleware `EnsureTableSession` dan view composer `layouts.base` membersihkan `table_id`, `cart.<table_id>`, dan `cart_session_id`. Tamu diarahkan ke menu dengan pesan bahwa meja sudah ditutup.
- Selama sesi masih aktif, tamu tidak dapat menambah item ke keranjang jika sesi sudah closed; route keranjang dilindungi middleware sesi meja.
- Ikon keranjang pada layout publik tidak ditampilkan saat konteks sesi meja sudah tidak aktif karena sesi ditutup.
- `cart_session_id` menyimpan ID sesi meja yang terakhir dipakai keranjang. Jika sesi aktif berganti (ID berbeda), keranjang lama dibersihkan dan `cart_session_id` diperbarui agar item dari sesi sebelumnya tidak terbawa.
- Jika tagihan sudah diminta (`requested`) atau dibayar (`paid`), middleware mengarahkan tamu ke halaman tagihan agar tidak menambah pesanan baru.

## 6. Notifikasi di Halaman Tamu

Halaman tamu menggunakan polling dan `sessionStorage` agar modal hanya muncul sekali per kejadian:

- **Halaman status pesanan** (`/order/{number}`) melakukan polling ke `/order/{number}/status` setiap 5 detik.
  - Modal **pesanan siap** muncul saat status order berubah menjadi `ready`.
  - Modal **pembayaran diterima** muncul saat `payment_status` berubah menjadi `paid`.
  - Modal **meja ditutup** muncul saat status sesi berubah dari `open` menjadi `closed`.
- **Halaman tagihan** (`/bill/{token}`) melakukan polling ke `/bill/{token}/status` setiap 5 detik.
  - Modal **pembayaran diterima** muncul saat status tagihan berubah menjadi `paid`.
  - Modal **meja ditutup** muncul saat status sesi berubah dari `open` menjadi `closed`.

Kunci `sessionStorage` yang dipakai saat ini:

| Halaman | Kejadian | Kunci |
| --- | --- | --- |
| Status pesanan | Pesanan siap / pembayaran diterima | `order-modal-shown:<nomor-order>:<jenis>` |
| Status pesanan | Meja ditutup | `order-closed-modal-shown:<nomor-order>` |
| Tagihan | Pembayaran diterima | `bill-paid-modal-shown:<token-tagihan>` |
| Tagihan | Meja ditutup | `bill-closed-modal-shown:<token-tagihan>` |

Modal meja ditutup hanya muncul pada transisi `open` → `closed`; jika sesi sudah `closed` saat halaman pertama dibuka, modal tidak ditampilkan.

## 7. Payment Gateway (Rencana, Belum Diimplementasi)

> **Status: rencana.** Belum ada route, controller, service, konfigurasi, atau migration tambahan untuk payment gateway di kode saat ini. Alur di bawah adalah rancangan M6.

### 7.1 Provider dan Metode

- Provider: **Midtrans Sandbox**.
- Metode awal: **QRIS**.
- Kartu dan e-wallet dapat ditambahkan opsional pada tahap berikutnya.

### 7.2 Alur Tamu

1. Tamu menekan **Minta Tagihan** jika belum memiliki tagihan.
2. Di halaman tagihan `/bill/{token}`, tamu memilih **Bayar Online**.
3. Server membuat transaksi ke Midtrans dan menyimpan payment gateway berstatus `pending`.
4. Halaman tagihan menampilkan QR pembayaran dari transaksi tersebut.
5. Midtrans mengirim notifikasi ke webhook aplikasi.
6. Webhook memverifikasi signature dan memperbarui status payment/tagihan.

### 7.3 Record Pembayaran Gateway

Payment gateway dicatat pada tabel `payments` dengan:

- `bill_id` mengarah ke tagihan yang dibayar; `order_id` `null` karena pembayaran level tagihan.
- `method = gateway`.
- `status = pending` saat transaksi dibuat.
- `reference` berisi order ID Midtrans.
- `amount` sebesar total tagihan; `tendered_amount` dan `change_amount` `null`.

### 7.4 Webhook dan Idempotency

- Webhook adalah route publik tanpa CSRF, karena dipanggil oleh Midtrans dari internet.
- Signature diverifikasi dengan **SHA512** menggunakan server key Midtrans (format signature Midtrans: `SHA512(order_id + status_code + gross_amount + server_key)`).
- Perubahan status tagihan dan payment dilakukan melalui `BillService` di dalam transaksi database dengan `lockForUpdate`.
- Notifikasi dapat datang lebih dari sekali; pemrosesan harus idempoten dan aman dijalankan ulang tanpa membuat payment ganda atau mengubah tagihan yang sudah `paid`.

### 7.5 Status Pending, Kedaluwarsa, dan Pengecekan Manual

- Jika tagihan masih memiliki payment gateway berstatus `pending`, tombol **Bayar Online** tidak membuat transaksi baru.
- Payment yang tidak selesai ditandai `failed` atau `expired` sesuai hasil notifikasi/pengecekan status.
- Untuk notifikasi yang terlambat atau hilang, status transaksi dapat dicek manual lewat API status Midtrans.

### 7.6 Batasan dan Fallback

- Pembayaran gateway hanya untuk **seluruh tagihan**; tidak boleh split dengan pembayaran tunai.
- Jika gateway gagal atau kedaluwarsa dan tidak ada payment berstatus `paid` untuk tagihan tersebut, kasir tetap dapat mencatat pembayaran manual.
- Selama pengembangan dan pengujian, webhook diakses melalui URL tunnel. URL notifikasi di dashboard Midtrans perlu diganti setiap kali URL tunnel berubah.

## 8. Catatan Keamanan

- **Server key Midtrans hanya disimpan di `.env`** dan tidak boleh ditulis di kode, konfigurasi yang di-commit, dokumentasi publik, atau repository.
- `.env` tidak boleh di-commit ke Git.
- Verifikasi signature webhook wajib dilakukan sebelum memproses perubahan pembayaran.
- Log webhook tidak boleh menampilkan server key atau data sensitif lainnya.
