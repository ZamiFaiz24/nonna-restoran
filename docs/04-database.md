# Database Design

| Field | Nilai |
| --- | --- |
| Versi | 0.1 (Draft) |
| Status | Review |
| DBMS | PostgreSQL 16 |
| Timezone | `Asia/Jakarta` |
| Referensi | [03-arsitektur.md](03-arsitektur.md) |

## 1. Konvensi

- Nama tabel **plural snake_case**, kolom **snake_case**.
- Primary key `id` bigint identity auto increment (`$table->id()` → `bigserial` di PostgreSQL).
- Semua tabel transaksional punya `created_at`, `updated_at`.
- Nominal uang: **integer rupiah** (`integer`), bukan decimal.
- Status memakai kolom string + PHP enum, bukan tabel referensi (jumlah status kecil & statis).
- Foreign key memakai constraint; `nullOnDelete` untuk data histori (mis. `menu_id` di `order_items`).
- Tidak ada soft delete di MVP; menu "dihapus" cukup dinonaktifkan (`is_available = false`).
- PostgreSQL: gunakan nama kolom/tabel huruf kecil; `unsignedInteger` diperlakukan sebagai `integer` biasa; `json` bisa dinaikkan ke `jsonb` bila perlu query.

## 2. ERD

```mermaid
erDiagram
    users ||--o{ orders : "confirmed_by"
    users ||--o{ payments : "received_by"
    users ||--o{ bookings : "handled_by"

    categories ||--o{ menus : "has"

    restaurant_tables ||--o{ orders : "dilayani"
    restaurant_tables ||--o{ bookings : "dipesan"

    orders ||--|{ order_items : "berisi"
    orders ||--o{ payments : "dibayar"

    menus ||--o{ order_items : "snapshot dari"

    categories {
        bigint id PK
        string name
        string slug UK
        int sort_order
        bool is_active
    }
    menus {
        bigint id PK
        bigint category_id FK
        string name
        string slug UK
        text description
        int price
        string image
        bool is_available
        bool is_featured
        int sort_order
    }
    restaurant_tables {
        bigint id PK
        string number UK
        string name
        tinyint capacity
        uuid qr_token UK
        string status
    }
    orders {
        bigint id PK
        string number UK
        bigint table_id FK
        string customer_name
        string status
        string payment_status
        int subtotal
        int tax
        int service
        int total
        uuid access_token UK
        bigint confirmed_by FK
        timestamp confirmed_at
        timestamp completed_at
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint menu_id FK
        string menu_name
        int unit_price
        smallint quantity
        int subtotal
        string status
    }
    payments {
        bigint id PK
        bigint order_id FK
        string method
        int amount
        string status
        string reference
        bigint received_by FK
        timestamp paid_at
    }
    bookings {
        bigint id PK
        string code UK
        string name
        string phone
        date booking_date
        time booking_time
        tinyint guests
        bigint table_id FK
        string status
    }
    users {
        bigint id PK
        string name
        string email UK
        string password
        string role
        bool is_active
    }
```

## 3. Spesifikasi Tabel

### 3.1 `users`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| name | varchar(100) | no | — | Nama staf |
| email | varchar(150) | no | — | Unique |
| password | varchar(255) | no | — | Hash |
| role | varchar(20) | no | `kasir` | `admin`, `kasir`, `kitchen` |
| is_active | boolean | no | true | Nonaktif = tidak bisa login |
| remember_token | varchar(100) | yes | null | |
| timestamps | | | | |

Index: `email` unique, `role`.

### 3.2 `categories`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| name | varchar(80) | no | — | Contoh: Breakfast |
| slug | varchar(100) | no | — | Unique, untuk URL |
| description | varchar(255) | yes | null | |
| sort_order | int | no | 0 | Urutan tampil |
| is_active | boolean | no | true | Sembunyikan kategori |
| timestamps | | | | |

Index: `slug` unique, `(is_active, sort_order)`.

### 3.3 `menus`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| category_id | bigint FK | no | — | `categories.id`, restrict on delete |
| name | varchar(120) | no | — | |
| slug | varchar(140) | no | — | Unique |
| description | text | yes | null | Deskripsi singkat |
| price | unsigned int | no | — | Rupiah, tanpa desimal |
| image | varchar(255) | yes | null | Path di disk `public` |
| is_available | boolean | no | true | false = "Habis" |
| is_featured | boolean | no | false | Tampil di beranda |
| sort_order | int | no | 0 | |
| timestamps | | | | |

Index: `slug` unique, `category_id`, `(is_available, sort_order)`.

### 3.4 `restaurant_tables`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| number | varchar(10) | no | — | Contoh: `05`, unique |
| name | varchar(60) | yes | null | Contoh: "Teras 1" |
| capacity | tinyint unsigned | no | 4 | Jumlah kursi |
| qr_token | uuid | no | — | Unique, dipakai di URL QR |
| status | varchar(20) | no | `available` | `available`, `occupied`, `reserved` |
| timestamps | | | | |

Index: `number` unique, `qr_token` unique, `status`.

### 3.5 `orders`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| number | varchar(20) | no | — | Unique, `ORD-YYMMDD-XXX` |
| table_id | bigint FK | yes | null | `restaurant_tables.id`, nullOnDelete |
| customer_name | varchar(100) | yes | null | Opsional |
| notes | varchar(500) | yes | null | Catatan pesanan |
| status | varchar(20) | no | `pending` | Lihat 4.1 |
| payment_status | varchar(20) | no | `unpaid` | `unpaid`, `paid`, `refunded` |
| subtotal | unsigned int | no | 0 | |
| tax | unsigned int | no | 0 | 10% subtotal |
| service | unsigned int | no | 0 | 5% subtotal |
| total | unsigned int | no | 0 | subtotal + tax + service |
| access_token | uuid | no | — | Unique, akses halaman status |
| confirmed_by | bigint FK | yes | null | `users.id`, nullOnDelete |
| confirmed_at | timestamp | yes | null | |
| completed_at | timestamp | yes | null | |
| cancelled_at | timestamp | yes | null | |
| cancel_reason | varchar(255) | yes | null | |
| timestamps | | | | |

Index: `number` unique, `access_token` unique, `status`, `created_at`, `table_id`.

### 3.6 `order_items`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| order_id | bigint FK | no | — | `orders.id`, cascade on delete |
| menu_id | bigint FK | yes | null | `menus.id`, nullOnDelete |
| menu_name | varchar(120) | no | — | Snapshot nama |
| unit_price | unsigned int | no | — | Snapshot harga |
| quantity | smallint unsigned | no | 1 | |
| subtotal | unsigned int | no | — | `unit_price × quantity` |
| notes | varchar(255) | yes | null | Catatan per item |
| status | varchar(20) | no | `pending` | `pending`, `ready` |
| timestamps | | | | |

Index: `order_id`, `menu_id`, `status`.

### 3.7 `payments`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| order_id | bigint FK | no | — | `orders.id`, cascade on delete |
| method | varchar(20) | no | — | `cash`, `card`, `qris`, `gateway` |
| amount | unsigned int | no | — | Nominal diterima |
| status | varchar(20) | no | `paid` | `pending`, `paid`, `failed`, `refunded` |
| reference | varchar(100) | yes | null | No. referensi EDC/gateway |
| received_by | bigint FK | yes | null | `users.id`, nullOnDelete |
| paid_at | timestamp | yes | null | |
| timestamps | | | | |

Index: `order_id`, `(status, paid_at)`.

### 3.8 `bookings`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| code | varchar(20) | no | — | Unique, contoh `BK-261126-004` |
| name | varchar(100) | no | — | |
| phone | varchar(20) | no | — | |
| email | varchar(150) | yes | null | |
| booking_date | date | no | — | |
| booking_time | time | no | — | Dalam jam operasional |
| guests | tinyint unsigned | no | 2 | 1–20 |
| table_id | bigint FK | yes | null | `restaurant_tables.id`, nullOnDelete |
| status | varchar(20) | no | `pending` | `pending`, `confirmed`, `cancelled`, `completed`, `no_show` |
| notes | varchar(500) | yes | null | |
| handled_by | bigint FK | yes | null | `users.id`, nullOnDelete |
| handled_at | timestamp | yes | null | |
| cancel_reason | varchar(255) | yes | null | |
| timestamps | | | | |

Index: `code` unique, `(booking_date, status)`, `phone`.

### 3.9 `settings`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| group | varchar(40) | no | `general` | `general`, `tax`, `hours` |
| key | varchar(80) | no | — | Unique |
| value | text | yes | null | Disimpan sebagai string |
| timestamps | | | | |

Index: `key` unique.

Key awal: `restaurant.name`, `restaurant.address`, `restaurant.phone`, `tax.rate` (10), `service.rate` (5), `hours.open` (09:00), `hours.close` (21:00).

### 3.10 `order_counters`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint PK | no | — | |
| date | date | no | — | Unique |
| last_number | unsigned int | no | 0 | Nomor urut terakhir hari itu |
| timestamps | | | | |

## 4. Enum & Transisi

### 4.1 Status Pesanan

| Status | Arti | Transisi yang diizinkan |
| --- | --- | --- |
| `pending` | Dibuat tamu, menunggu kasir | `confirmed`, `cancelled` |
| `confirmed` | Diterima kasir, masuk dapur | `preparing`, `cancelled` |
| `preparing` | Sedang dimasak | `ready`, `cancelled` |
| `ready` | Siap disajikan | `completed`, `cancelled` |
| `completed` | Selesai & dibayar | — |
| `cancelled` | Dibatalkan | — |

Aturan tambahan:
- `completed` hanya jika `payment_status = paid` (BR-07).
- Setiap transisi mencatat `confirmed_by`, `completed_at`, atau `cancelled_at` + `cancel_reason`.

### 4.2 Status Pembayaran

`unpaid → paid → refunded` (refund hanya Fase 2).

### 4.3 Status Booking

`pending → confirmed → completed`, atau `pending/confirmed → cancelled` / `no_show`.

## 5. Urutan Migrasi

1. `users` (modifikasi tabel bawaan: tambah `role`, `is_active`)
2. `categories`
3. `menus`
4. `restaurant_tables`
5. `settings`
6. `order_counters`
7. `orders`
8. `order_items`
9. `payments`
10. `bookings`

Catatan: tabel `cache`, `jobs` bawaan Laravel tetap dipakai (session driver diganti `file` agar tidak bergantung DB).

## 6. Seeder Demo

| Seeder | Isi |
| --- | --- |
| `UserSeeder` | `admin@restoran.test`, `kasir@restoran.test`, `kitchen@restoran.test` (password `password`) |
| `CategorySeeder` | Breakfast, Lunch, Dinner |
| `MenuSeeder` | 10 menu dengan harga rupiah & gambar dari `public/img` |
| `TableSeeder` | 6 meja (`01`–`06`) + `qr_token` |
| `SettingSeeder` | Pajak 10, service 5, jam buka 09:00–21:00 |
| `DemoOrderSeeder` | Opsional: 2 pesanan contoh (1 pending, 1 preparing) untuk demo kitchen |

Gunakan `php artisan migrate:fresh --seed` untuk reset data demo.
