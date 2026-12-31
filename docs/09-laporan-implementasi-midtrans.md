# Laporan Implementasi Pembayaran QRIS Midtrans

Tanggal laporan: 31 Desember 2026

## 1. Status Singkat

- Branch: `feature/midtrans-bill-payment`
- Basis diff: `HEAD` (`71e2bab`)
- Status perubahan: **belum di-commit / belum di-push**
- Implementasi backend QRIS Core API Midtrans untuk pembayaran seluruh tagihan meja sudah selesai, termasuk hardening race charge in-flight, notifikasi sukses terlambat, prioritas action QR, isolasi konfigurasi static SDK, dan penanganan status `404` yang konservatif untuk charge ambigu.
- Frontend/view untuk menampilkan QR dan polling status **belum disentuh** pada tahap ini.
- File diff: `docs/midtrans-implementation.diff` adalah snapshot 3.168 baris dari sebelum audit isolasi konfigurasi static dan status `404`; artefak ini tidak diregenerasi pada audit terakhir karena tidak menjalankan command.

## 2. Ringkasan Perubahan

| File | Perubahan utama |
| --- | --- |
| `app/Services/MidtransGateway.php` | Charge QRIS via `CoreApi::charge()` (`POST /v2/charge`) dengan `Idempotency-Key` stabil, prioritas action `generate-qr-code-v2` lalu `generate-qr-code`, validasi URL action, pengambilan PNG server-side dengan Basic Auth, validasi gambar PNG, klasifikasi error definitif/ambigu, cek status via `Transaction::status()`, snapshot/restore konfigurasi static `Midtrans\Config` di `try/finally` termasuk preservasi opsi cURL global |
| `app/Services/PaymentGateway.php` | Kontrak `createPayment()`, `fetchQrImage()`, `getTransactionStatus()`, `verifySignature()`; dokumen menegaskan `found = false` belum membuktikan transaksi tidak pernah dibuat |
| `app/Services/BillService.php` | Lifecycle Payment gateway `pending` dengan lease charge in-flight, pemulihan QR tanpa charge kedua, rekonsiliasi status resmi, transisi paid/failed, proteksi pembayaran manual, status `404` konservatif tetap `pending`, pencatatan kelebihan pembayaran pada webhook sukses terlambat |
| `app/Http/Controllers/Public/BillController.php` | Endpoint `POST /bill/{token}/pay`, kontrak JSON final, respons error `502`/`503` |
| `app/Http/Controllers/Public/MidtransWebhookController.php` | Penerima webhook `POST /webhooks/midtrans`, validasi signature dan nominal, pemrosesan idempoten |
| `app/Exceptions/` | `GatewayDefinitiveException`, `GatewayAmbiguousException`, `GatewayQrException`, `GatewayRecoveryException` |
| `app/Models/Payment.php` | Field recovery `gateway_transaction_id`, `gateway_qr_url`, lease charge `gateway_charge_token`/`gateway_charge_lease_until`, dan jejak `overpayment_detected_at` |
| `database/migrations/2026_12_31_000001_add_gateway_recovery_fields_to_payments_table.php` | Menambah kolom recovery nullable pada `payments` |
| `database/migrations/2026_12_31_000002_add_gateway_lifecycle_fields_to_payments_table.php` | Menambah kolom lease charge dan jejak kelebihan pembayaran nullable pada `payments` |
| `app/Providers/AppServiceProvider.php` | Binding `PaymentGateway` ke `MidtransGateway` |
| `bootstrap/app.php` | Pengecualian CSRF hanya untuk `webhooks/midtrans` |
| `routes/web.php` | Route publik pembayaran tagihan dan webhook Midtrans |
| `tests/Feature/MidtransBillPaymentTest.php` | Test endpoint, mapping respons Core API, validasi URL, recovery, status API, webhook, proteksi pembayaran manual, restore konfigurasi static sukses/gagal, `202` ambigu, serta lease kedaluwarsa dengan status `404` |
| `tests/Unit/MidtransGatewayTest.php` | Test verifikasi signature SHA512 |
| `docs/07-alur-pembayaran.md` | Dokumentasi alur QRIS aktual, kontrak JSON, recovery, kegagalan, batasan |
| `docs/midtrans-implementation.diff` | Snapshot diff tahap sebelumnya; belum diperbarui untuk audit isolasi config static/status `404` |

## 3. Kontrak JSON Final

`POST /bill/{token}/pay` sukses (`200 OK`):

```json
{
  "transaction_id": "0d8178e1-c6c7-4ab4-81a6-893be9d924ab",
  "qr_image": "data:image/png;base64,iVBORw0KGgo...",
  "payment_url": null
}
```

- `transaction_id` adalah `transaction_id` asli Midtrans Core API.
- `qr_image` adalah data URI PNG (`data:image/png;base64,...`) yang siap dipakai frontend sebagai `<img>`.
- `payment_url` selalu `null` karena alur Core API QRIS tidak menyediakan URL pembayaran/deep link.
- Server key, Basic Auth, dan action URL tidak pernah dikembalikan ke browser.
- `qr_string` tidak digunakan dan tidak dikembalikan karena bukan bagian dari kontrak Core API QRIS yang diverifikasi.

## 4. Rujukan Midtrans yang Digunakan

- Core API QRIS: `https://docs.midtrans.com/reference/qris`
  - `POST /v2/charge` dengan `payment_type = qris`.
  - Respons sukses `status_code = 201` berisi `transaction_id` dan `actions`.
  - Action `generate-qr-code` / `generate-qr-code-v2` adalah `GET` URL untuk memperoleh gambar QR PNG.
  - `generate-qr-code-v2` dideskripsikan sebagai action baru untuk QR format ASPI (dengan border), sedangkan `generate-qr-code` adalah QR tanpa border; aplikasi memprioritaskan v2 dan memakai v1 sebagai fallback.
- API Headers & Idempotency: `https://docs.midtrans.com/reference/api-headers`
  - Header opsional `Idempotency-Key` untuk request retry yang aman; SDK 2.6.2 menyediakan `Config::$paymentIdempotencyKey` yang diteruskan sebagai header tersebut.
  - Maksimum panjang key 46 karakter; key diterima untuk semua `POST` kecuali `/token` dan `/account`.
  - Masa berlaku key **5 menit**; setelah itu Midtrans dapat memproses request yang sama sebagai operasi baru (misalnya charge kedua mendapat konflik `406`).
  - Respons HTTP `202` saat retry dengan key sama berarti request pertama masih diproses; aplikasi memperlakukan `202` sebagai hasil ambigu dan mempertahankan Payment `pending`.
- Get Status API: `https://docs.midtrans.com/reference/get-transaction-status`
  - `GET /v2/{order_id}/status` dengan Basic Auth server key.
  - Respons berisi `status_code`, `transaction_status`, `transaction_id`, `gross_amount`.
  - Status `404` berarti transaksi tidak ditemukan; dokumen tidak menjamin `404` sebagai bukti definitif untuk charge yang timeout/masih diproses, sehingga aplikasi memperlakukannya konservatif.
- API Authorization: `https://docs.midtrans.com/docs/api-authorization-headers.md`
  - Basic Auth memakai server key sebagai username dan password kosong.
- SDK terpasang `midtrans/midtrans-php` 2.6.2:
  - `CoreApi::charge()` → `POST /v2/charge`.
  - `Transaction::status()` → `GET /v2/{id}/status`.
  - `vendor/midtrans/midtrans-php/Midtrans/Config.php`: properti static global (`$serverKey`, `$clientKey`, `$isProduction`, `$isSanitized`, `$is3ds`, `$paymentIdempotencyKey`, `$curlOptions`).
  - `vendor/midtrans/midtrans-php/Midtrans/ApiRequestor.php`: menambahkan header `Idempotency-Key` dari `Config::$paymentIdempotencyKey` (baris 112) dan menggabungkan `Config::$curlOptions`; jika opsi cURL non-kosong tanpa `CURLOPT_HTTPHEADER`, SDK mengganti header default dengan array kosong (baris 115-125), sehingga gateway menyiapkan fallback header sementara untuk panggilan status ketika opsi cURL global tidak memiliki header.

## 5. Alur dan Recovery

- Nominal dan `order_id` selalu berasal dari database (`Payment`/`Bill`), bukan request pelanggan.
- `Payment.reference` menyimpan `order_id` Midtrans dengan format `BILL-{bill_id}-{random}`.
- Payment baru disimpan `pending` sebelum charge, bersama lease charge (`gateway_charge_token` dan `gateway_charge_lease_until`) di transaksi database singkat; lock tidak ditahan selama network call.
- Charge memakai `Idempotency-Key` stabil berbasis `Payment.reference` (`order_id`), panjang 46 karakter, hanya dikirim ke Midtrans dan tidak dikembalikan ke browser.
- Konfigurasi static SDK diisolasi: sebelum `CoreApi::charge()` atau `Transaction::status()`, gateway menyimpan snapshot properti yang diubah, lalu memulihkan semuanya di blok `finally` setelah sukses maupun exception. Opsi cURL global caller dipertahankan; timeout charge connect 5 detik/total 30 detik diterapkan sementara.
- Request kedua saat lease charge pertama masih aktif tidak melakukan Get Status API dan tidak menandai Payment gagal; server mengembalikan `503` yang jelas, Payment tetap `pending`, dan pembayaran manual tetap diblokir. Lease yang kedaluwarsa tidak dengan sendirinya membuat Payment gagal.
- Setelah charge sukses, `transaction_id` dan action URL tervalidasi disimpan hanya bila token lease masih cocok dan Payment masih `pending`, sebelum gambar QR diambil. Endpoint juga memeriksa Payment masih `pending` sebelum dan sesudah fetch QR.
- Jika pengambilan gambar QR gagal:
  - Payment tetap `pending`, bukan `failed`.
  - Retry mengambil ulang QR dari action URL yang sama.
  - Tidak membuat charge kedua.
- Jika action tidak tersedia atau pengambilan gagal:
  - Server memanggil Get Status API berdasarkan `Payment.reference`.
  - Status `settlement`/`capture` sukses → Payment dan Bill menjadi `paid`.
  - Status `deny`/`cancel`/`expire`/`failure` → Payment menjadi `failed`.
  - Status `404` (baik dengan maupun tanpa `gateway_transaction_id`, termasuk setelah lease kedaluwarsa) → Payment tetap `pending`, respons `503` recovery; bukan bukti definitif untuk charge ambigu, sehingga pembayaran manual dan charge kedua tetap diblokir sampai webhook/status resmi menyelesaikan transaksi.
  - Status `pending` tanpa QR action → tetap `pending`, respons `503` jelas.
  - Error status API, nominal tidak cocok, atau transaction ID berbeda → tetap `pending`, respons `503`.
- Kegagalan definitif charge (400/401/402/403/404/405/410/422) menandai Payment `failed` dan mengembalikan `502`.
- Kegagalan ambigu (timeout, jaringan, 5xx, 406, `202` saat request lain masih diproses, respons tanpa `transaction_id`) mempertahankan Payment `pending` dan mengembalikan `503`.
- Selama Payment gateway `pending`:
  - Kasir tidak dapat mencatat pembayaran manual.
  - Request pelanggan tidak membuat charge kedua.
- Setelah Payment `failed`:
  - Kasir dapat mencatat pembayaran manual.
  - Request online berikutnya dapat membuat transaksi baru.
- Webhook tetap mencocokkan `Payment.reference`, memverifikasi signature SHA512, memvalidasi nominal, dan memproses secara idempoten.
- Jika webhook sukses valid datang setelah Bill sudah lunas (misalnya via pembayaran manual atau transaksi lain), Payment gateway tetap dicatat `paid` dengan `paid_at` dan `overpayment_detected_at`; Bill/order tidak diubah lagi dan tidak ada refund otomatis. Pengiriman ulang webhook tidak mengubah jejak tersebut dan tetap dibalas `200`.

## 6. Diff

Diff lengkap tahap sebelumnya tersedia di:

- `docs/midtrans-implementation.diff` — snapshot unified diff sebelum audit terakhir; tidak diregenerasi pada audit ini.

Ringkasan snapshot diff sebelumnya (18 file):

```text
app/Exceptions/GatewayAmbiguousException.php       |    7 +
app/Exceptions/GatewayDefinitiveException.php      |    7 +
app/Exceptions/GatewayQrException.php              |   17 +
app/Exceptions/GatewayRecoveryException.php        |    7 +
app/Http/Controllers/Public/BillController.php     |   37 +
.../Public/MidtransWebhookController.php           |   67 +
app/Models/Payment.php                             |    7 +
app/Providers/AppServiceProvider.php               |    4 +-
app/Services/BillService.php                       |  632 ++++++++-
app/Services/MidtransGateway.php                   |  396 +++++-
app/Services/PaymentGateway.php                    |   25 +-
bootstrap/app.php                                  |    3 +
...d_gateway_recovery_fields_to_payments_table.php |   26 +
..._gateway_lifecycle_fields_to_payments_table.php |   28 +
docs/07-alur-pembayaran.md                         |  119 +-
routes/web.php                                     |    8 +
tests/Feature/MidtransBillPaymentTest.php          | 1367 ++++++++++++++++++++
tests/Unit/MidtransGatewayTest.php                 |   32 +-
18 files changed, 2700 insertions(+), 89 deletions(-)
```

## 7. Status Verifikasi

- Pada audit terakhir (isolasi konfigurasi static SDK dan penanganan status `404`), test, Pint, Artisan, dan Composer **tidak dijalankan** sesuai instruksi user; test yang ditambah/diubah pada audit ini **belum dieksekusi**.
- Hasil verifikasi sebelum audit terakhir (hanya berlaku untuk kondisi sebelum perubahan ini):
  - Test terarah (MidtransBillPaymentTest, MidtransGatewayTest, TableBillingTest): **42 passed, 410 assertions**
  - Full test suite: **132 passed, 708 assertions**
  - Laravel Pint: **passed**
- Selama audit terakhir tidak ada panggilan API Midtrans sungguhan, akses/perubahan `.env`, dependency baru, commit, atau push.

## 8. Keterbatasan dan Verifikasi Sandbox yang Tersisa

- Seluruh test menggunakan fake/mock, belum ada panggilan sandbox nyata.
- Test race menggunakan interleaving deterministik melalui seam gateway (request kedua dan percobaan pembayaran manual dijalankan saat charge pertama belum selesai), bukan dua proses paralel nyata; database yang dipakai test bukan uji beban konkurensi produksi.
- Perlu verifikasi sandbox untuk:
  - perilaku endpoint action QR terhadap header Basic Auth server key, pemilihan `generate-qr-code-v2` bila tersedia, dan header `Content-Type` aktual gambar QR,
  - penerimaan `Idempotency-Key` pada `POST /v2/charge`, header yang benar-benar dikirim oleh SDK, serta perilaku respons `202` saat request dengan key sama masih diproses (belum dicakup fake test),
  - apakah Get Status API dapat mengembalikan `404` sementara untuk charge yang masih diproses lalu charge tersebut tetap berhasil kemudian, dan perilaku setelah masa berlaku key 5 menit habis,
  - bentuk aktual respons Get Status API QRIS, khususnya apakah status `pending` menyertakan `actions`,
  - perilaku nyata dua request paralel dan pemulihan setelah proses berhenti saat lease charge masih aktif/kedaluwarsa.
- Jika charge ambigu dan Get Status API hanya melaporkan `pending` tanpa action QR, atau melaporkan `404`, Payment tetap `pending`; penyelesaian menunggu webhook atau status resmi yang definitif.
- Konsekuensi operasional: tagihan dengan Payment `pending` akibat charge ambigu/`404` tetap memblokir pembayaran manual dan charge baru sampai ada penyelesaian resmi (webhook/status) atau rekonsiliasi manual; tidak ada background job atau UI pembatalan otomatis untuk transaksi ambigu.
