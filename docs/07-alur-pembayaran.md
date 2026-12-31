# Alur Pembayaran Meja

Dokumen ini menjelaskan alur sesi meja, tagihan, dan pembayaran yang sudah berjalan di aplikasi, termasuk integrasi payment gateway Midtrans QRIS untuk pelunasan tagihan meja.

## 1. Ringkasan

- **Sesi meja** (`table_sessions`) adalah satu kunjungan aktif pada satu meja. Satu meja hanya boleh memiliki satu sesi aktif. Sesi dibuka saat tamu mulai memesan dan ditutup oleh kasir setelah tagihan selesai.
- **Tagihan** (`bills`) adalah satu tagihan per sesi meja. Tagihan menggabungkan seluruh order aktif dalam sesi yang sama, lalu dihitung subtotal, pajak, service, dan totalnya.
- **Pembayaran** dicatat pada tabel `payments`. Pembayaran level meja terhubung ke `bill_id` dan boleh dipecah ke beberapa metode. Order lama yang tidak memiliki sesi meja (`table_session_id = null`) tetap dibayar per order melalui `order_id`.
- Pembayaran manual yang tersedia saat ini adalah **tunai (`cash`)**, **kartu (`card`)**, dan **QRIS manual (`qris`)** yang dicatat kasir. Metode **gateway** digunakan untuk pembayaran QRIS Midtrans atas seluruh tagihan meja.

Route utama yang sudah ada:

| Route | Kegunaan |
| --- | --- |
| `GET /bill/{token}` (`bill.show`) | Halaman tagihan tamu |
| `GET /bill/{token}/status` (`bill.status`) | Polling status tagihan tamu |
| `POST /bill/{token}/pay` (`bill.pay`) | Memulai pembayaran QRIS Midtrans untuk seluruh tagihan |
| `POST /webhooks/midtrans` (`webhooks.midtrans`) | Menerima notifikasi pembayaran Midtrans |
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

Kolom penting: `order_id` (nullable), `bill_id` (nullable), `method`, `amount`, `tendered_amount`, `change_amount`, `status`, `reference`, `gateway_transaction_id`, `gateway_qr_url`, `gateway_charge_token`, `gateway_charge_lease_until`, `overpayment_detected_at`, `received_by`, `paid_at`.

Metode pembayaran:

| Method | Status implementasi |
| --- | --- |
| `cash` | Sudah berjalan (pembayaran manual kasir) |
| `card` | Sudah berjalan (pembayaran manual kasir, wajib referensi) |
| `qris` | Sudah berjalan (pembayaran manual kasir, wajib referensi) |
| `gateway` | Sudah berjalan untuk QRIS Midtrans atas seluruh tagihan meja |

Status pembayaran yang digunakan: `pending`, `paid`, `failed`, `refunded`. Pembayaran manual yang berhasil dicatat dengan status `paid`. Payment gateway dimulai dengan status `pending`; status sukses Midtrans mengubahnya menjadi `paid`; status gagal atau kedaluwarsa (`deny`, `cancel`, `expire`, `failure`) dipetakan menjadi `failed`. Status `refunded` tersedia untuk notifikasi refund, tetapi belum memiliki alur otomatis lanjutan pada tagihan.

## 3. Alur per Peran

| Peran | Langkah | Status order | Status tagihan | Status pembayaran |
| --- | --- | --- | --- | --- |
| **Tamu** | Scan QR meja dan checkout order | `pending`, `payment_status = unpaid` | Belum ada tagihan | Belum ada payment |
| **Tamu** | Memantau status; dapur memproses dan menyiapkan order | `confirmed` → `preparing` → `ready` | Belum ada tagihan | Belum ada payment |
| **Tamu** | Menekan **Minta Tagihan** setelah semua order siap | Order tetap `ready`/`completed`/`cancelled` | `requested` | Belum ada payment |
| **Tamu** | Membayar ke kasir atau memakai gateway QRIS | Order pada tagihan menjadi `payment_status = paid` setelah lunas | `paid` setelah pembayaran lengkap | Payment manual `paid`; gateway `pending` → `paid` melalui webhook |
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
| — | Pembayaran manual tidak boleh dicatat saat masih ada transaksi gateway `pending`. | `BillService::pay()` memeriksa Payment `gateway` berstatus `pending` di dalam transaksi dan lock Bill yang sama, lalu menolak dengan error. Setelah Payment gateway `failed` atau kedaluwarsa, pembayaran manual kembali dapat dicatat. |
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

## 7. Payment Gateway QRIS Midtrans

> **Status: sudah diimplementasikan di backend.** Frontend untuk menampilkan QR dan memperbarui tampilan status belum termasuk tahap ini.

### 7.1 Provider dan Kontrak QRIS Midtrans

- Provider: **Midtrans** dengan metode **QRIS** melalui **Core API legacy** (`Midtrans\CoreApi::charge()` ke `POST /v2/charge` dengan `payment_type = qris`).
- SDK: `midtrans/midtrans-php` versi `2.6.2`.
- Alur Snap, SnapBI, dan MPM tidak digunakan. Snap token tidak boleh dipakai sebagai `transaction_id`.
- Berdasarkan dokumentasi resmi Core API QRIS Midtrans, respons charge sukses (`status_code = 201`) berisi `transaction_id` asli dan array `actions`. Aplikasi memprioritaskan action `generate-qr-code-v2` (format QRIS ASPI dengan border yang diperkenalkan Midtrans sebagai metode baru), lalu fallback ke `generate-qr-code` (format tanpa border) bila v2 tidak tersedia; keduanya wajib `method = GET` dan URL action mengembalikan **gambar QR PNG**. Respons Core API QRIS ini tidak diasumsikan memiliki `qr_string`.
- Dokumen resmi `API Headers & Idempotency` mendukung header opsional `Idempotency-Key` untuk request API, dan SDK `midtrans/midtrans-php` 2.6.2 meneruskannya melalui `Midtrans\Config::$paymentIdempotencyKey`. Untuk `POST /v2/charge`, aplikasi mengirim key stabil berbasis `Payment.reference` (`order_id`), dengan panjang 46 karakter (batas maksimum Midtrans). Key ini hanya dikirim ke Midtrans, tidak disimpan sebagai secret, dan tidak pernah dikembalikan ke browser. Dokumen resmi menyatakan masa berlaku key adalah **5 menit** dan setelah itu Midtrans dapat memproses request yang sama sebagai operasi baru (misalnya charge kedua bisa mendapat konflik `406`), serta respons `202` berarti request dengan key sama masih diproses. Karena itu aplikasi tidak melakukan retry charge otomatis setelah key/lease kedaluwarsa; Payment ambigu tetap `pending`.
- Sebelum memanggil SDK, `MidtransGateway` menyimpan nilai static `Midtrans\Config` yang akan diubah (`serverKey`, `clientKey`, `isProduction`, `isSanitized`, `is3ds`, `paymentIdempotencyKey`, `curlOptions`) dan memulihkan semuanya di blok `finally`, baik panggilan sukses maupun exception. Opsi cURL global caller dipertahankan; untuk charge, timeout connect 5 detik dan total 30 detik diterapkan sementara tanpa membuang opsi lain. SDK `ApiRequestor` menggabungkan header default hanya jika `CURLOPT_HTTPHEADER` tidak kosong; untuk panggilan status dengan opsi cURL global tanpa header, gateway menambahkan header fallback sementara agar header Authorization tidak hilang. Semua nilai global caller tetap dipulihkan setelah panggilan.
- Representasi QR yang dipilih untuk frontend adalah **data URI PNG** (`qr_image`). Backend mengambil gambar dari action URL menggunakan HTTPS dan Basic Auth server key (`Authorization: Basic base64(server_key + ":")`), tanpa mengikuti redirect. Host wajib sama dengan host API Midtrans sesuai environment: `api.sandbox.midtrans.com` (sandbox) atau `api.midtrans.com` (production). URL dengan skema selain HTTPS, host lain, port lain, userinfo, atau action non-GET ditolak sebelum request keluar.
- Respons pengambilan gambar harus berstatus `200`, `Content-Type: image/png`, dan memiliki signature PNG yang valid. Server key dan header Authorization tidak pernah dikirim ke browser; action URL tidak dikembalikan ke browser dan tidak dijadikan proxy terbuka.
- Pengecekan status transaksi menggunakan SDK `Midtrans\Transaction::status($orderId)` (`GET /v2/{order_id}/status`) dengan autentikasi Basic server key. Respons resmi berisi `status_code`, `transaction_status`, `transaction_id`, dan `gross_amount`; status `404` berarti transaksi tidak ditemukan. Namun untuk charge yang timeout/ambigu, `404` bukan bukti definitif bahwa transaksi tidak pernah dibuat: request charge bisa masih diproses atau belum terlihat saat status dicek, dan idempotency key hanya membantu retry selama masa berlakunya. Pengecekan ini dipakai untuk rekonsiliasi Payment `pending` tanpa membuat charge baru, dan hasil `404` tidak langsung menandai Payment `failed`.

### 7.2 Alur Tamu

1. Tamu meminta tagihan meja hingga Bill berstatus `requested`.
2. Di halaman tagihan `/bill/{token}`, tamu memilih **Bayar Online**.
3. Frontend memanggil `POST /bill/{token}/pay`. Server mengunci Bill dan memvalidasi status serta total dari database.
4. Jika sudah ada Payment gateway `pending`, server tidak membuat Payment/charge baru. Bila lease charge pertama masih aktif (request lain sedang memanggil Midtrans), server langsung mengembalikan `503` bahwa pembayaran sedang diproses tanpa menandai Payment gagal. Bila tidak ada lease aktif, server mencoba mengambil ulang QR dari action URL tersimpan; jika action belum ada atau gagal diambil, server memeriksa status transaksi yang sama melalui Get Status API.
5. Untuk Payment baru, server menyimpan Payment `pending` beserta lease charge (token dan batas waktu) dalam transaksi database singkat, lalu memanggil Core API Midtrans di luar transaksi dengan `order_id = Payment.reference`, nominal dari Payment/Bill (bukan dari request pelanggan), dan `Idempotency-Key` stabil. Setelah respons sukses, server menyimpan `transaction_id` dan action URL tervalidasi hanya bila token lease masih miliknya dan Payment masih `pending`, lalu mengambil gambar QR.
6. Server mengambil gambar QR dari action URL dan mengembalikan `transaction_id`, `qr_image` (data URI PNG `image/png`), dan `payment_url` (`null`).
7. Frontend berikutnya menampilkan QR dari `qr_image` langsung sebagai `<img>`.
8. Pelanggan membayar dengan aplikasi mobile banking/e-wallet.
9. Midtrans mengirim notifikasi ke `POST /webhooks/midtrans`.
10. Webhook memverifikasi signature dan memperbarui status Payment, Bill, serta `payment_status` order terkait.
11. Halaman tagihan memperbarui status menjadi lunas melalui polling `GET /bill/{token}/status`.

### 7.3 Kontrak `POST /bill/{token}/pay`

Respons sukses (`200 OK`):

```json
{
  "transaction_id": "0d8178e1-c6c7-4ab4-81a6-893be9d924ab",
  "qr_image": "data:image/png;base64,iVBORw0KGgo...",
  "payment_url": null
}
```

- `transaction_id` wajib berisi `transaction_id` asli dari Midtrans Core API, bukan Snap token atau order ID.
- `qr_image` adalah data URI `data:image/png;base64,...` dari gambar QR PNG Midtrans; dapat langsung dipakai frontend sebagai sumber `<img>`. Field ini selalu berupa string valid pada respons sukses.
- `payment_url` selalu `null` pada alur Core API QRIS karena respons QRIS Midtrans tidak menyediakan URL pembayaran/deep link.
- Nominal dan `order_id` tidak diambil dari body request.
- Jika tagihan belum `requested` atau sudah lunas, server mengembalikan `422 Unprocessable Entity` dengan `{ "message": "..." }`.
- Jika request diulang saat Payment gateway masih `pending`, server memakai Payment yang sama:
  - Jika lease charge pertama masih aktif, server tidak melakukan status check dan mengembalikan `503 Service Unavailable` "Pembayaran online sedang diproses. Silakan coba lagi beberapa saat lagi."; Payment tetap `pending` dan pembayaran manual tetap diblokir.
  - Jika action URL/gambar QR masih dapat diambil, respons `200` mengembalikan `transaction_id` dan QR yang sama tanpa charge baru.
  - Jika QR belum dapat diambil dan/atau belum tersedia, server memeriksa status transaksi ke Get Status API Midtrans. Jika status masih `pending`, server mengembalikan `503 Service Unavailable` dengan pesan jelas dan Payment tetap `pending`.
- Jika gateway menolak pembuatan transaksi secara definitif (misalnya error validasi/autentikasi 400/401/402/403/404/405/410/422), Payment ditandai `failed` dan server mengembalikan `502 Bad Gateway`.
- Jika hasil charge ambigu (timeout, gangguan jaringan, error 5xx, `202` request masih diproses, atau `406` order ID sudah digunakan), Payment **tidak** ditandai `failed`; Payment tetap `pending`, server mengembalikan `503 Service Unavailable`, dan retry tidak membuat charge kedua.
- Jika charge berhasil tetapi action QR tidak valid (host/skema tidak diizinkan, action hilang, atau metode bukan GET) atau pengambilan gambar QR gagal, Payment tetap `pending` dengan `transaction_id` tersimpan; server mengembalikan `503`. Retry memulihkan transaksi yang sama.
- Rekonsiliasi status melalui Get Status API:
  - `settlement`/`capture` sukses -> Payment dan Bill menjadi `paid`, server mengembalikan `422` "Tagihan ini sudah dibayar."
  - `deny`/`cancel`/`expire`/`failure` -> Payment menjadi `failed`, server mengembalikan `422` bahwa transaksi sebelumnya gagal/kedaluwarsa.
  - `404` transaksi tidak ditemukan (baik Payment sudah memiliki `gateway_transaction_id` maupun belum) tidak diperlakukan sebagai bukti definitif untuk charge ambigu. Payment tetap `pending`, server mengembalikan `503` recovery, dan tidak membuka pembayaran manual atau charge kedua; Payment dapat diselesaikan kemudian oleh webhook atau status resmi yang ditemukan. Lease yang sudah kedaluwarsa tidak mengubah hasil `404` menjadi kegagalan definitif.
  - `pending` tanpa QR action -> Payment tetap `pending` dan server mengembalikan `503`; tidak ada charge kedua.
  - Gangguan saat cek status, nominal tidak cocok, atau transaction ID berbeda -> Payment tetap `pending` dan server mengembalikan `503`.

### 7.4 Record Pembayaran Gateway

Payment gateway dicatat pada tabel `payments` dengan:

- `bill_id` mengarah ke tagihan yang dibayar; `order_id` `null` karena pembayaran level tagihan.
- `method = gateway`.
- `status = pending` saat transaksi dibuat.
- `reference` berisi Midtrans `order_id` unik dengan format `BILL-{bill_id}-{random}`; nilai ini dipakai untuk webhook dan pengecekan status.
- `gateway_transaction_id` menyimpan `transaction_id` asli Midtrans untuk pemulihan dan respons ulang.
- `gateway_qr_url` menyimpan action URL QR yang sudah divalidasi (HTTPS + host Midtrans); tidak berisi server key.
- `gateway_charge_token` dan `gateway_charge_lease_until` menyimpan lease charge yang sedang berjalan. Lease dibuat dalam transaksi pembuatan Payment, dibersihkan setelah charge selesai/gagal, dan tidak menahan lock database selama network call. SDK charge dibatasi connect timeout 5 detik dan total timeout 30 detik; lease berlaku 120 detik agar request kedua tidak merekonsiliasi charge yang masih berjalan.
- `overpayment_detected_at` diisi bila notifikasi sukses valid datang setelah Bill sudah lunas atau tidak lagi dapat dilunasi; Payment gateway tetap dicatat `paid` dan nominal kelebihan dapat dihitung dari total Payment `paid` untuk Bill dibanding `Bill.total`.
- `amount` sebesar total tagihan; `tendered_amount` dan `change_amount` `null`.
- `received_by` dan `paid_at` bernilai `null` sampai pembayaran sukses.
- Server key tidak pernah disimpan di database.

### 7.5 Webhook dan Idempotency

- Webhook adalah route publik tanpa auth dan tanpa CSRF, karena dipanggil oleh Midtrans dari internet.
- Signature diverifikasi dengan **SHA512** menggunakan server key Midtrans (format signature Midtrans: `SHA512(order_id + status_code + gross_amount + server_key)`).
- Payload dengan signature tidak valid ditolak sebelum data diubah.
- Sebelum update, server mencocokkan `order_id` Midtrans dengan `Payment.reference`, nominal notifikasi dengan `Payment.amount`, serta memastikan Payment terhubung ke Bill.
- Perubahan status tagihan dan payment dilakukan melalui `BillService` di dalam transaksi database dengan `lockForUpdate`.
- Status sukses Midtrans (`settlement`, atau `capture` dengan `status_code = 200` dan `fraud_status` `accept`/tidak ada) menandai Payment `paid`, Bill `paid`, dan `payment_status` order terkait `paid`. `OrderStatus` tidak diubah menjadi `paid`.
- Jika notifikasi sukses valid datang setelah Bill sudah lebih dulu lunas melalui pembayaran manual atau transaksi lain, Payment gateway tetap dicatat `paid` (dengan `paid_at`) dan `overpayment_detected_at` diisi sebagai jejak kelebihan pembayaran. Bill dan order tidak diubah/dilunasi ulang, dan tidak ada refund otomatis.
- Status gagal/kedaluwarsa (`deny`, `cancel`, `expire`, `failure`) menandai Payment `failed` dan tidak melunasi Bill.
- Status `pending` tidak mengubah Payment. Status refund/chargeback ditandai `refunded` pada Payment tanpa mengubah Bill yang sudah lunas.
- Notifikasi dapat datang lebih dari sekali; pemrosesan idempoten dan aman dijalankan ulang tanpa membuat payment ganda, mengubah `paid_at`/`overpayment_detected_at` yang sudah tercatat, atau mengubah tagihan yang sudah `paid`. Respons webhook tetap `200` sehingga Midtrans tidak terus mengulang notifikasi yang sudah diproses.

### 7.6 Status Pending dan Pembayaran Manual Kasir

- Jika tagihan masih memiliki Payment gateway berstatus `pending`, permintaan `POST /bill/{token}/pay` baru tidak membuat charge kedua. Server mencoba memulihkan QR dan/atau memeriksa status transaksi yang sama; jika belum memungkinkan, server mengembalikan `503` dengan status yang jelas.
- Selama Payment gateway `pending` masih ada, `BillService::pay()` menolak pencatatan pembayaran manual oleh kasir. Pemeriksaan dilakukan di dalam transaksi dan lock Bill yang sama, tanpa membuat Payment atau mengubah status Bill/order. Ini juga berlaku saat charge sedang berjalan (lease aktif), charge ambigu, atau QR gagal diambil.
- Payment gateway ditandai `failed` hanya jika kegagalan definitif dari gateway, webhook Midtrans menyatakan gagal/kedaluwarsa (`deny`, `cancel`, `expire`, `failure`), atau Get Status API resmi mengembalikan `transaction_status` gagal/kedaluwarsa. Status `404`/tidak ditemukan tidak dipakai sebagai satu-satunya dasar definitif untuk charge ambigu. Setelah Payment definitif `failed`, kasir dapat mencatat pembayaran manual selama tagihan belum lunas.
- Bila pembayaran manual sudah tercatat lebih dulu lalu notifikasi sukses gateway datang terlambat, Payment gateway tetap dicatat `paid` dengan `overpayment_detected_at` agar kasir dapat menindaklanjuti kelebihan pembayaran; tidak ada refund otomatis.
- Untuk notifikasi yang terlambat atau hilang, retry pembayaran online akan memeriksa status resmi Midtrans dan menyelaraskan Payment/Bill.

### 7.7 Batasan dan Fallback

- Pembayaran gateway hanya untuk **seluruh tagihan**; tidak boleh split dengan pembayaran tunai.
- Jika gateway gagal definitif atau kedaluwarsa dan tidak ada payment berstatus `paid` untuk tagihan tersebut, kasir tetap dapat mencatat pembayaran manual.
- Jika charge berhasil tetapi response/action QR hilang sebelum tersimpan, atau charge ambigu lalu Get Status API melaporkan `pending` tanpa action QR, Payment tetap `pending` dan belum dapat menampilkan QR. Retry mengembalikan `503` yang jelas tanpa charge kedua sampai webhook/status resmi mengubah status transaksi. Hasil status `404` juga menahan Payment tetap `pending` sampai ada bukti resmi lain; konsekuensinya pembayaran manual dan charge baru untuk tagihan tersebut tetap terblokir. Belum ada job latar belakang atau UI pembatalan otomatis untuk kasus ini.
- Jika Get Status API sendiri gagal/timeout, Payment tetap `pending` dan tidak ditandai gagal.
- Jika proses PHP berhenti paksa saat charge berjalan, lease akan kedaluwarsa setelah 120 detik; Payment tetap `pending` sampai request berikutnya memeriksa status resmi atau webhook datang. Karena Get Status API `404` belum membuktikan charge ambigu tidak pernah dibuat, Payment tidak otomatis diubah menjadi `failed`; tagihan tersebut dapat tertahan `pending` (pembayaran manual dan charge baru diblokir) sampai transaksi muncul di status/webhook atau direkonsiliasi manual. Masa berlaku idempotency key Midtrans adalah 5 menit, sehingga aplikasi tidak membuat charge ulang otomatis setelah lease habis.
- Selama pengembangan dan pengujian, webhook diakses melalui URL tunnel. URL notifikasi di dashboard Midtrans perlu diganti setiap kali URL tunnel berubah.

## 8. Catatan Keamanan

- **Server key Midtrans hanya disimpan di `.env`** dan tidak boleh ditulis di kode, konfigurasi yang di-commit, dokumentasi publik, atau repository.
- `.env` tidak boleh di-commit ke Git.
- Verifikasi signature webhook wajib dilakukan sebelum memproses perubahan pembayaran.
- Log webhook tidak boleh menampilkan server key atau data sensitif lainnya.
