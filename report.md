# Laporan Praktikum / UAS Interoperabilitas — REST API Laravel

## 1. Identitas

| Keterangan | Data |
|---|---|
| Nama | Wisnu Nugraha |
| NIM | 362558302080 |
| Kelas | 2E |
| Program Studi | D4 Teknologi Rekayasa Perangkat Lunak |
| Institusi | Politeknik Negeri Banyuwangi |
| Repository | https://github.com/Wisnugrahaw/praktikum-api |

---

## 2. Ringkasan Project

Project ini adalah **REST API** yang dibangun dengan Laravel. API menyediakan tiga kelompok fitur:

1. **Auth** — registrasi, login (token berbasis *abilities*), profil, dan logout.
2. **Blog** — CRUD/BREAD blog dengan pembatasan *abilities* token dan kepemilikan data.
3. **Book Rentals (Penyewaan Buku)** — CRUD penyewaan buku dengan perhitungan biaya sewa otomatis, validasi melalui Form Request, serta otorisasi berbasis *role* (`admin`/`user`) dan kepemilikan data.

Semua respons API menggunakan format **JSON**.

### Teknologi yang Digunakan

| Teknologi | Versi | Kegunaan |
|---|---|---|
| PHP | ^8.3 (diuji di PHP 8.4) | Bahasa pemrograman |
| Laravel Framework | 13.x | Framework REST API |
| Laravel Sanctum | 4.x | Autentikasi berbasis Personal Access Token (Bearer) + *abilities* |
| SQLite | — | Database (file `database/database.sqlite`; `:memory:` saat testing) |
| Pest | 4.x | Framework Unit Testing & Integration (Feature) Testing |
| Laravel Pint | 1.x | Code formatter |

---

## 3. Struktur File Utama

| File | Keterangan |
|---|---|
| `routes/api.php` | Definisi seluruh endpoint API |
| `app/Http/Controllers/Api/AuthController.php` | Register, login, profile, logout |
| `app/Http/Controllers/Api/BlogController.php` | CRUD blog |
| `app/Http/Controllers/Api/BookRentalController.php` | CRUD penyewaan buku |
| `app/Http/Requests/Api/StoreBookRentalRequest.php` | Validasi tambah penyewaan |
| `app/Http/Requests/Api/UpdateBookRentalRequest.php` | Validasi ubah penyewaan |
| `app/Models/BookRental.php` | Model penyewaan buku + relasi `user()` |
| `app/Support/RentalCalculator.php` | Logika bisnis: biaya sewa, denda, cek kepemilikan |
| `database/migrations/2026_12_04_034205_create_book_rentals_table.php` | Skema tabel `book_rentals` |
| `tests/Unit/RentalCalculatorTest.php` | Unit test `RentalCalculator` |
| `tests/Feature/Api/BookRentalTest.php` | Integration test endpoint penyewaan buku |
| `tests/Feature/Api/AuthApiTest.php` | Integration test endpoint autentikasi |

### Skema Tabel `book_rentals`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | Auto increment |
| `user_id` | foreignId | Relasi ke `users.id`, `cascadeOnDelete` |
| `book_title` | string | Judul buku |
| `borrower_name` | string | Nama peminjam |
| `rental_days` | unsignedInteger | Durasi sewa (hari) |
| `daily_rate` | unsignedInteger | Tarif harian, default `5000` |
| `total_cost` | unsignedInteger | Total biaya, default `0` |
| `status` | string | `borrowed` / `returned`, default `borrowed` |
| `created_at`, `updated_at` | timestamp | `timestamps()` |

---

## 4. Daftar Endpoint API

Base URL: `http://localhost:8000/api`

Endpoint yang membutuhkan autentikasi wajib menyertakan header:

```
Authorization: Bearer <token>
Accept: application/json
```

### 4.1 Auth

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| POST | `/api/register` | Tidak | Registrasi user baru (`name`, `email`, `password`, `password_confirmation`) |
| POST | `/api/login` | Tidak | Login (`email`, `password`, `mode` opsional: `read`/`edit`/`delete`/`manage`), mengembalikan `token_type`, `token`, `abilities` |
| GET | `/api/profile` | Ya | Menampilkan profil user yang login |
| POST | `/api/logout` | Ya | Logout dan menghapus token yang sedang dipakai |

Pemetaan `mode` login ke *abilities* token:

| Mode | Abilities |
|---|---|
| `read` (default) | `blogs:read` |
| `edit` | `blogs:read`, `blogs:update` |
| `delete` | `blogs:read`, `blogs:delete` |
| `manage` | `blogs:read`, `blogs:update`, `blogs:create`, `blogs:delete` |

### 4.2 Blog

| Method | Endpoint | Auth / Ability | Keterangan |
|---|---|---|---|
| GET | `/api/blogs` | Ya / `blogs:read` | Menampilkan daftar blog |
| GET | `/api/blog/{id}` | Ya / `blogs:read` | Detail blog (hanya pemilik) |
| POST | `/api/blogs` | Ya | Menambahkan blog |
| PUT | `/api/blog/{id}` | Ya / `blogs:update` | Mengubah blog (hanya pemilik) |
| DELETE | `/api/blog/{id}` | Ya / `blogs:delete` | Menghapus blog (hanya pemilik) |

### 4.3 Book Rentals (Penyewaan Buku)

| Method | Endpoint | Auth | Otorisasi | Keterangan |
|---|---|---|---|---|
| GET | `/api/rentals` | Ya | `admin`: semua data; `user`: data miliknya | Daftar penyewaan |
| POST | `/api/rentals` | Ya | Semua user login | Membuat penyewaan (`201 Created`) |
| GET | `/api/rentals/{rental}` | Ya | `admin` atau pemilik | Detail penyewaan |
| PUT/PATCH | `/api/rentals/{rental}` | Ya | `admin` atau pemilik | Mengubah penyewaan, `total_cost` dihitung ulang |
| DELETE | `/api/rentals/{rental}` | Ya | `admin` atau pemilik | Menghapus penyewaan |

Contoh request `POST /api/rentals`:

```json
{
  "book_title": "Clean Architecture",
  "borrower_name": "Wisnu Nugraha",
  "rental_days": 3,
  "daily_rate": 5000
}
```

Contoh response (`201 Created`):

```json
{
  "message": "Data penyewaan buku berhasil dibuat.",
  "data": {
    "id": 1,
    "user_id": 1,
    "book_title": "Clean Architecture",
    "borrower_name": "Wisnu Nugraha",
    "rental_days": 3,
    "daily_rate": 5000,
    "total_cost": 15000,
    "status": "borrowed",
    "created_at": "2026-12-04T04:00:00.000000Z",
    "updated_at": "2026-12-04T04:00:00.000000Z"
  }
}
```

### Ringkasan Kode Status HTTP

| Kode | Arti | Kapan Terjadi |
|---|---|---|
| `200` | OK | Request berhasil |
| `201` | Created | Register / tambah penyewaan berhasil |
| `401` | Unauthorized | Tidak mengirim token / token tidak valid |
| `403` | Forbidden | Token tidak memiliki *ability* atau bukan pemilik/admin |
| `404` | Not Found | Data tidak ditemukan |
| `422` | Unprocessable Content | Validasi gagal / kredensial login salah |

---

## 5. Implementasi 6 Komponen Wajib

### 5.1 Authentikasi

- Menggunakan **Laravel Sanctum** (trait `HasApiTokens` pada model `User`).
- `POST /api/register` membuat user baru dengan password yang di-*hash*.
- `POST /api/login` memverifikasi kredensial dengan `Hash::check()`. Jika salah, dilempar `ValidationException` (HTTP `422`). Jika benar, dibuat **Personal Access Token** via `$user->createToken("blog-{$mode}", $abilities)`.
- Seluruh endpoint privat dibungkus `Route::middleware('auth:sanctum')`, sehingga request tanpa token valid ditolak dengan HTTP `401`.
- `POST /api/logout` menghapus token aktif (`currentAccessToken()->delete()`), sehingga token tidak dapat dipakai lagi.

### 5.2 Otorisasi

Otorisasi diterapkan dalam tiga lapis:

1. **Token Abilities (Sanctum)** — endpoint blog dilindungi middleware `abilities:blogs:read`, `abilities:blogs:update`, dan `abilities:blogs:delete`. Token dengan *ability* yang tidak sesuai mendapat HTTP `403`.
2. **Kepemilikan Data (Ownership)** — pada blog, `EnsureOwnerTrait` memastikan hanya pemilik yang dapat membaca/mengubah/menghapus. Pada penyewaan buku, `RentalCalculator::isOwnedBy($rental->user_id, $user->id)` dipakai untuk mengecek pemilik.
3. **Role-based (admin/user)** — pada `BookRentalController`:
   - `index`: jika `role !== 'admin'`, query difilter `where('user_id', $user->id)`; admin melihat semua data.
   - `show`, `update`, `destroy`: hanya `admin` **atau** pemilik data yang diizinkan, selain itu dikembalikan HTTP `403` dengan pesan berbahasa Indonesia.

```php
private function canAccess(Request $request, BookRental $rental): bool
{
    $user = $request->user();

    return $user->role === 'admin'
        || RentalCalculator::isOwnedBy($rental->user_id, $user->id);
}
```

### 5.3 CRUD

`BookRentalController` didaftarkan sebagai resource API:

```php
Route::middleware('auth:sanctum')->group(function () {
    // ...
    Route::apiResource('rentals', BookRentalController::class);
});
```

| Operasi | Method Controller | Keterangan |
|---|---|---|
| Create | `store` | Menghitung `total_cost` dengan `RentalCalculator::calculateTotalCost()`, menyimpan `user_id` dari user login dan `status = 'borrowed'`, response `201` |
| Read (list) | `index` | Daftar penyewaan (difilter sesuai role) beserta relasi `user` |
| Read (detail) | `show` | Detail penyewaan (cek otorisasi) |
| Update | `update` | Mengubah data dan menghitung ulang `total_cost` dari `rental_days` × `daily_rate` |
| Delete | `destroy` | Menghapus data penyewaan |

Logika bisnis dipisahkan ke class `App\Support\RentalCalculator`:

- `DEFAULT_DAILY_RATE = 5000`, `LATE_FINE_PER_DAY = 2000`
- `calculateTotalCost(int $days, int $dailyRate = 5000): int` — melempar `InvalidArgumentException` jika durasi < 1 atau tarif negatif.
- `calculateLateFine(int $lateDays): int` — `0` jika tidak terlambat, selain itu `lateDays × 2000`.
- `isOwnedBy(?int $ownerId, ?int $userId): bool` — `true` hanya jika keduanya tidak `null` dan sama.

### 5.4 Validation

Validasi penyewaan buku menggunakan **Form Request** dengan pesan error berbahasa Indonesia:

| Field | `StoreBookRentalRequest` | `UpdateBookRentalRequest` |
|---|---|---|
| `book_title` | `required\|string\|min:3\|max:255` | `sometimes\|required\|string\|min:3\|max:255` |
| `borrower_name` | `required\|string\|min:3\|max:100` | `sometimes\|required\|string\|min:3\|max:100` |
| `rental_days` | `required\|integer\|min:1\|max:30` | `sometimes\|required\|integer\|min:1\|max:30` |
| `daily_rate` | `sometimes\|integer\|min:1000` | `sometimes\|integer\|min:1000` |
| `status` | — | `sometimes\|required\|in:borrowed,returned` |

Jika validasi gagal, Laravel otomatis mengembalikan HTTP `422` dengan format:

```json
{
  "message": "Judul buku wajib diisi. (and 2 more errors)",
  "errors": {
    "book_title": ["Judul buku wajib diisi."],
    "borrower_name": ["Nama peminjam wajib diisi."],
    "rental_days": ["Durasi sewa wajib diisi."]
  }
}
```

Validasi juga diterapkan pada `AuthController` (register: `name`, `email` unik, `password` min 8 + konfirmasi; login: `email`, `password`).

### 5.5 Integration Testing

Integration (Feature) test menggunakan Pest dengan trait `RefreshDatabase` (database SQLite `:memory:`), `Sanctum::actingAs()`, dan Bearer token asli.

**`tests/Feature/Api/BookRentalTest.php`**

| No | Skenario | Ekspektasi |
|---|---|---|
| 1 | Akses `/api/rentals` tanpa login | `401` |
| 2 | Membuat penyewaan valid | `201`, tersimpan di DB, `total_cost = 15000` |
| 3 | Payload kosong / tidak valid | `422` + error validasi berbahasa Indonesia, DB tetap kosong |
| 4 | User biasa melihat daftar | Hanya data miliknya |
| 5 | Pemilik `GET`, `PUT`, `DELETE` datanya | `200`, `total_cost` dihitung ulang (`25000`), data terhapus |
| 6 | User lain `GET`, `PUT`, `DELETE` data bukan miliknya | `403`, data tidak berubah |
| 7 | Admin melihat semua & menghapus data user lain | `200`, data terhapus |

**`tests/Feature/Api/AuthApiTest.php`**

| No | Skenario | Ekspektasi |
|---|---|---|
| 1 | Register data valid | `201`, user tersimpan, password tidak dikembalikan |
| 2 | Register data tidak valid | `422` (`name`, `email`, `password`) |
| 3 | Login valid `mode = manage` | `200`, `token_type`, `token`, `abilities` |
| 4 | Login kredensial salah | `422`, tidak ada token dibuat |
| 5 | `/api/profile` & `/api/logout` dengan Bearer token | `200`, token terhapus dari `personal_access_tokens` |
| 6 | `/api/profile` tanpa token | `401` |

Selain itu, test bawaan `tests/Feature/Api/BlogCrudTest.php` tetap dipertahankan dan lulus.

### 5.6 Unit Testing

Unit test menguji logika bisnis secara terisolasi (tanpa database/HTTP) menggunakan **dataset** Pest.

**`tests/Unit/RentalCalculatorTest.php`**

| Method | Skenario yang diuji |
|---|---|
| `calculateTotalCost` | Perhitungan normal (beberapa dataset), tarif default, `days < 1` → exception, `dailyRate < 0` → exception |
| `calculateLateFine` | `0` hari → `0`, negatif → `0`, positif (`1` → `2000`, `3` → `6000`) |
| `isOwnedBy` | Pemilik → `true`, bukan pemilik → `false`, owner `null` → `false`, user `null` → `false` |

Test bawaan `tests/Unit/BlogOwnershipTest.php` juga tetap dipertahankan dan lulus.

---

## 6. Cara Menjalankan Project

### 6.1 Instalasi

```bash
git clone https://github.com/Wisnugrahaw/praktikum-api.git
cd praktikum-api
composer install
cp .env.example .env        # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

Pastikan `.env` menggunakan SQLite:

```
DB_CONNECTION=sqlite
```

### 6.2 Migrasi Database

```bash
php artisan migrate
```

### 6.3 Menjalankan Server

```bash
php artisan serve
```

API dapat diakses di `http://localhost:8000/api`. Dokumentasi API otomatis (Scramble) tersedia di `http://localhost:8000/docs/api`.

### 6.4 Contoh Alur Penggunaan

```bash
# 1. Register
curl -X POST http://localhost:8000/api/register -H "Accept: application/json" \
  -d "name=Wisnu" -d "email=wisnu@example.com" -d "password=password123" -d "password_confirmation=password123"

# 2. Login (simpan nilai "token" dari response)
curl -X POST http://localhost:8000/api/login -H "Accept: application/json" \
  -d "email=wisnu@example.com" -d "password=password123" -d "mode=manage"

# 3. Membuat penyewaan buku
curl -X POST http://localhost:8000/api/rentals -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -d "book_title=Clean Architecture" -d "borrower_name=Wisnu Nugraha" -d "rental_days=3"
```

### 6.5 Menjalankan Pengujian

```bash
# Seluruh test
php artisan test

# Hanya unit test
php artisan test --testsuite=Unit

# File tertentu
php artisan test tests/Feature/Api/BookRentalTest.php
```

---

## 7. Hasil Pengujian (`php artisan test`)

Output aktual dari menjalankan `php artisan test`:

```
   PASS  Tests\Unit\BlogOwnershipTest
  ✓ memeriksa siapa pemilik blog with dataset "pemilik"                                                          0.01s
  ✓ memeriksa siapa pemilik blog with dataset "pengguna lain"
  ✓ memeriksa siapa pemilik blog with dataset "tanpa owner"

   PASS  Tests\Unit\ExampleTest
  ✓ that true is true                                                                                            0.01s

   PASS  Tests\Unit\RentalCalculatorTest
  ✓ menghitung total biaya sewa sesuai durasi dan tarif harian with dataset "3 hari x 5000"
  ✓ menghitung total biaya sewa sesuai durasi dan tarif harian with dataset "1 hari x 7500"
  ✓ menghitung total biaya sewa sesuai durasi dan tarif harian with dataset "30 hari x 1000"
  ✓ menghitung total biaya sewa sesuai durasi dan tarif harian with dataset "tarif gratis"
  ✓ menggunakan tarif harian default jika tarif tidak diberikan
  ✓ melempar exception jika durasi sewa kurang dari 1 hari with (0)
  ✓ melempar exception jika durasi sewa kurang dari 1 hari with (-1)
  ✓ melempar exception jika tarif harian negatif
  ✓ menghitung denda keterlambatan dengan benar with dataset "tidak terlambat"
  ✓ menghitung denda keterlambatan dengan benar with dataset "hari negatif"
  ✓ menghitung denda keterlambatan dengan benar with dataset "terlambat 1 hari"
  ✓ menghitung denda keterlambatan dengan benar with dataset "terlambat 3 hari"
  ✓ memeriksa kepemilikan data penyewaan with dataset "pemilik"
  ✓ memeriksa kepemilikan data penyewaan with dataset "bukan pemilik"
  ✓ memeriksa kepemilikan data penyewaan with dataset "tanpa owner"
  ✓ memeriksa kepemilikan data penyewaan with dataset "tanpa user"

   PASS  Tests\Feature\Api\AuthApiTest
  ✓ register dengan data valid berhasil membuat user baru                                                        0.34s
  ✓ register dengan data tidak valid gagal 422                                                                   0.04s
  ✓ login dengan kredensial valid mode manage mengembalikan token dan abilities                                  0.03s
  ✓ login dengan kredensial salah gagal 422                                                                      0.03s
  ✓ akses profile dan logout dengan bearer token berhasil serta token terhapus                                   0.04s
  ✓ akses profile tanpa token ditolak 401                                                                        0.02s

   PASS  Tests\Feature\Api\BlogCrudTest
  ✓ it create dan simpan blog testing                                                                            0.03s
  ✓ it list atau menampilkan daftar blog kepada pengguna yang punya izin membaca                                 0.02s
  ✓ it menampilkan detail blog kepada pengguna yang punya izin membaca                                           0.02s
  ✓ it ubah judul dan isi blog dari milik pribadi                                                                0.02s
  ✓ it hapus blog dari milik pribadi dengan izin hapus                                                           0.02s

   PASS  Tests\Feature\Api\BookRentalTest
  ✓ menolak akses daftar penyewaan jika belum login                                                              0.02s
  ✓ user dapat membuat data penyewaan buku baru                                                                  0.02s
  ✓ validasi gagal 422 jika payload penyewaan kosong atau tidak valid                                            0.03s
  ✓ user hanya melihat daftar penyewaan miliknya sendiri                                                         0.02s
  ✓ pemilik dapat melihat, mengubah, dan menghapus data penyewaannya                                             0.03s
  ✓ user lain ditolak 403 saat mencoba melihat, mengubah, atau menghapus data bukan miliknya                     0.02s
  ✓ admin dapat melihat dan menghapus data penyewaan milik user lain                                             0.02s

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response                                                                0.03s

  Tests:    39 passed (101 assertions)
  Duration: 1.06s
```

**Kesimpulan:** Seluruh **39 test lulus (101 assertions, 0 failed)**. Keenam komponen wajib — Authentikasi, Otorisasi, CRUD, Validation, Integration Testing, dan Unit Testing — telah diimplementasikan dan terverifikasi melalui pengujian otomatis.
