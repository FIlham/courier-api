# Courier API

REST API untuk mengelola master data **Kurir (Courier)**, dibangun dengan Laravel. Mendukung operasi CRUD lengkap, dengan endpoint daftar kurir yang memiliki pagination, sorting, pencarian nama, dan filter level.

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Instalasi](#instalasi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Menjalankan Test](#menjalankan-test)
- [Skema Database](#skema-database)
- [Dokumentasi API](#dokumentasi-api)
- [Struktur Kode](#struktur-kode)
- [Keputusan Desain](#keputusan-desain)
- [Code Style](#code-style)
- [Batasan](#batasan)

## Fitur

- CRUD data kurir (`index`, `show`, `store`, `update`, `destroy`)
- Level kurir 1 sampai 5
- Daftar kurir dengan:
  - pagination
  - urutan default berdasarkan nama kurir
  - opsi urut berdasarkan tanggal didaftarkan
  - pencarian nama (`?search=budi+agung` cocok dengan "Budiono Hadi Agung")
  - filter level (`?level=2,3`)
- Validasi input lengkap pada `store`, `update`, dan parameter `index`
- Feature test dan unit test otomatis

## Teknologi

- PHP 8.2+
- Laravel 11 atau 12
- SQLite (default, tanpa setup tambahan) atau MySQL
- PHPUnit
- Laravel Pint (code style)

## Instalasi

Prasyarat: PHP 8.2+, Composer, dan ekstensi PHP `sqlite3` (atau `pdo_mysql` bila memakai MySQL).

```bash
git clone <URL-REPOSITORY>
cd courier-api

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite   # Windows: type nul > database\database.sqlite
php artisan migrate --seed
```

Perintah `--seed` mengisi tabel dengan 50 data kurir contoh.

Untuk memakai MySQL, ubah bagian database di `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=courier_api
DB_USERNAME=root
DB_PASSWORD=
```

## Menjalankan Aplikasi

```bash
php artisan serve
```

API dapat diakses di `http://localhost:8000/api/couriers`.

> Kirim header `Accept: application/json` pada setiap request agar error (404, 422) dikembalikan dalam format JSON.

## Menjalankan Test

```bash
php artisan test
```

Test memakai trait `RefreshDatabase` sehingga database pengembangan tidak terpengaruh.

Cakupan test:

| File | Yang diuji |
|---|---|
| `tests/Feature/CourierIndexTest.php` | pagination, sort default dan override, search, filter level, kombinasi, validasi parameter |
| `tests/Feature/CourierShowDestroyTest.php` | show mengembalikan data, 404, destroy menghapus data dari database |
| `tests/Feature/CourierStoreUpdateTest.php` | data tersimpan ke database, validasi (level di luar 1-5, email/telepon tidak valid atau duplikat, field wajib), unique mengabaikan diri sendiri saat update |
| `tests/Unit/CourierScopeTest.php` | scope `search` dan `levels` pada model |

## Skema Database

Tabel `couriers`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, PK | |
| `name` | string(100), index | Nama lengkap kurir |
| `email` | string(150), unique, nullable | Email kontak |
| `phone` | string(20), unique | Nomor telepon |
| `level` | tinyint unsigned, index, default 1 | Level kurir, 1 sampai 5 |
| `vehicle_type` | string(30), nullable | Jenis kendaraan (motor, mobil, van) |
| `vehicle_plate` | string(15), unique, nullable | Plat nomor kendaraan |
| `city` | string(100), nullable | Kota/area operasional |
| `is_active` | boolean, default true | Status aktif kurir |
| `created_at` | timestamp | **Tanggal didaftarkan** |
| `updated_at` | timestamp | |

Alasan pemilihan kolom: data identitas dan kontak (`name`, `email`, `phone`) dibutuhkan untuk menghubungi kurir, data kendaraan dan area (`vehicle_type`, `vehicle_plate`, `city`) umum pada operasional pengiriman, `level` sesuai brief, dan `is_active` untuk menandai kurir yang sedang bertugas tanpa harus menghapus datanya. Index dipasang pada `name` dan `level` karena kedua kolom dipakai untuk sort dan filter.

## Dokumentasi API

Base URL: `/api`

| Method | Endpoint | Aksi | Respons sukses |
|---|---|---|---|
| GET | `/couriers` | Daftar kurir | 200 |
| POST | `/couriers` | Tambah kurir | 201 |
| GET | `/couriers/{id}` | Detail kurir | 200 |
| PUT / PATCH | `/couriers/{id}` | Ubah kurir | 200 |
| DELETE | `/couriers/{id}` | Hapus kurir | 204 |

### GET /api/couriers

Query parameter (semua opsional, dapat dikombinasikan):

| Parameter | Nilai | Default | Keterangan |
|---|---|---|---|
| `sort` | `name`, `registered_at` | `name` | `registered_at` mengurutkan berdasarkan tanggal didaftarkan (`created_at`) |
| `direction` | `asc`, `desc` | `asc` | Arah pengurutan |
| `search` | teks | - | Kurir cocok jika **semua kata** pada kata kunci ada di nama |
| `level` | `1` sampai `5`, dipisah koma | - | Mis. `level=2,3` hanya level 2 dan 3 |
| `per_page` | 1 sampai 100 | 15 | Jumlah data per halaman |
| `page` | angka | 1 | Nomor halaman |

Contoh:

```bash
# Default: urut nama, halaman pertama
curl -H "Accept: application/json" "http://localhost:8000/api/couriers"

# Urut berdasarkan tanggal didaftarkan, terbaru lebih dulu
curl -H "Accept: application/json" "http://localhost:8000/api/couriers?sort=registered_at&direction=desc"

# Cari kurir bernama "Budiono Hadi Agung"
curl -H "Accept: application/json" "http://localhost:8000/api/couriers?search=budi+agung"

# Hanya level 2 dan 3, kombinasi dengan pencarian
curl -H "Accept: application/json" "http://localhost:8000/api/couriers?level=2,3&search=agung&per_page=10"
```

Contoh respons:

```json
{
  "data": [
    {
      "id": 1,
      "name": "Budiono Hadi Agung",
      "email": "budi@example.com",
      "phone": "081234567890",
      "level": 3,
      "vehicle_type": "motor",
      "vehicle_plate": "L 1234 AB",
      "city": "Surabaya",
      "is_active": true,
      "created_at": "2026-12-07T08:00:00.000000Z",
      "updated_at": "2026-12-07T08:00:00.000000Z"
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/couriers?page=1",
    "last": "http://localhost:8000/api/couriers?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 1
  }
}
```

Parameter tidak valid (mis. `level=9` atau `sort=foo`) menghasilkan status **422**.

### GET /api/couriers/{id}

Mengembalikan seluruh data kurir. Jika ID tidak ditemukan, respons **404**.

```bash
curl -H "Accept: application/json" http://localhost:8000/api/couriers/1
```

### POST /api/couriers

```bash
curl -X POST http://localhost:8000/api/couriers \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{
    "name": "Budiono Hadi Agung",
    "email": "budi@example.com",
    "phone": "081234567890",
    "level": 3,
    "vehicle_type": "motor",
    "vehicle_plate": "L 1234 AB",
    "city": "Surabaya"
  }'
```

Aturan validasi:

| Field | Aturan |
|---|---|
| `name` | wajib, string, 2 sampai 100 karakter |
| `email` | opsional, format email, maks 150 karakter, unik |
| `phone` | wajib, 8 sampai 15 digit (boleh diawali `+`), unik |
| `level` | wajib, integer 1 sampai 5 |
| `vehicle_type` | opsional, string, maks 30 karakter |
| `vehicle_plate` | opsional, string, maks 15 karakter, unik |
| `city` | opsional, string, maks 100 karakter |
| `is_active` | opsional, boolean |

Respons sukses: **201** beserta data kurir. Validasi gagal: **422**.

Contoh respons 422:

```json
{
  "message": "The level field must be between 1 and 5.",
  "errors": {
    "level": ["The level field must be between 1 and 5."]
  }
}
```

### PUT / PATCH /api/couriers/{id}

Aturan validasi sama dengan `POST`, dengan pengecualian:

- nilai unik (`email`, `phone`, `vehicle_plate`) tidak bentrok dengan data kurir itu sendiri
- `PATCH` bersifat parsial: field `name`, `phone`, dan `level` tidak wajib dikirim ulang

Respons sukses: **200** beserta data terbaru. ID tidak ditemukan: **404**. Validasi gagal: **422**.

### DELETE /api/couriers/{id}

Menghapus kurir secara permanen. Respons sukses: **204** tanpa body. ID tidak ditemukan: **404**.

## Struktur Kode

```
app/
├── Http/
│   ├── Controllers/CourierController.php   # controller tipis, memakai route model binding
│   ├── Requests/
│   │   ├── IndexCourierRequest.php         # validasi parameter index
│   │   ├── StoreCourierRequest.php         # validasi tambah kurir
│   │   └── UpdateCourierRequest.php        # validasi ubah kurir
│   └── Resources/CourierResource.php       # format respons JSON
└── Models/Courier.php                      # fillable, casts, scope search & levels
database/
├── factories/CourierFactory.php
├── migrations/*_create_couriers_table.php
└── seeders/CourierSeeder.php
routes/api.php                              # Route::apiResource('couriers', ...)
tests/
├── Feature/                                # test endpoint
└── Unit/                                   # test scope model
```

## Keputusan Desain

- **Controller tipis.** Validasi dipindah ke Form Request, transformasi respons ke API Resource, dan logika query ke scope model (`scopeSearch`, `scopeLevels`).
- **Pencarian per kata.** Kata kunci dipecah berdasarkan spasi dan setiap kata dicocokkan dengan `LIKE %kata%` pada `name` (kondisi AND). Maka `budi agung` cocok dengan "Budiono Hadi Agung". Pendekatan ini cukup untuk skala data tes; untuk data besar dapat diganti full-text index.
- **Tanggal didaftarkan = `created_at`.** Tidak ada kolom tambahan sehingga tidak ada data ganda.
- **Hard delete.** Sesuai brief, `destroy` menghapus data dari database (tanpa soft delete).
- **Sort stabil.** `index` menambahkan `orderBy('id')` sebagai tie-breaker agar urutan antarhalaman konsisten.
- **Whitelist parameter sort.** Hanya `name` dan `registered_at` yang diterima, sehingga nama kolom tidak bisa diinjeksi dari request.
- **Level sebagai integer 1-5.** Dibatasi lewat validasi; rentang nilai ditegakkan di lapisan aplikasi.
- **`store` disertakan** walau brief poin 3 hanya menyebut `index, show, update, destroy`, karena poin 6 membahas validasi `store` dan data perlu bisa dibuat lewat API.

## Code Style

Proyek memakai [Laravel Pint](https://laravel.com/docs/pint) (standar PSR-12).

```bash
./vendor/bin/pint          # merapikan kode
./vendor/bin/pint --test   # hanya memeriksa
```

## Batasan

- Tidak ada autentikasi/otorisasi; seluruh endpoint terbuka karena di luar cakupan brief.
- Tidak ada soft delete; data yang dihapus tidak dapat dipulihkan.