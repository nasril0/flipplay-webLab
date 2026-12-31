# FlipPlay — REST API + Frontend (Laravel 12)

## Deskripsi Proyek

**FlipPlay** adalah aplikasi katalog dan koleksi hiburan — anime, manga, drama, dan light novel — yang dikembangkan secara bertahap: berawal dari simulasi OOP (Modul 3), menjadi REST API lengkap dengan Laravel 12 (Modul 4–5), lalu dihubungkan dengan frontend JavaScript murni (Modul 6 Pemrograman Web).

Backend menyediakan katalog publik (pencarian & filter jenis), autentikasi JWT (register, login, logout, profil), pengelolaan koleksi pengguna (relasi many-to-many `media` ↔ `users`), otorisasi berbasis role (`user` / `creator`), **Creator Studio** untuk CRUD konten beserta upload thumbnail, serta **Recently Viewed** untuk mencatat dan menampilkan kembali media yang terakhir dikunjungi pengguna. Frontend berupa satu halaman statis yang memanggil API melalui satu fungsi `apiFetch()` terpusat.

## Teknologi

- **Backend:** PHP 8.2+, Laravel 12, MySQL/MariaDB (opsional SQLite), JWT (`php-open-source-saver/jwt-auth`), Eloquent ORM, Form Request Validation, API Resource
- **Frontend:** JavaScript murni (tanpa build tool), HTML, CSS
- **Pengujian:** PHPUnit (30 test) dan Postman (`postman/FlipPlay.postman_collection.json`, 56 request)

## Prasyarat

- PHP **8.2+** dengan ekstensi umum Laravel (`openssl`, `mbstring`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `pdo`, serta `pdo_mysql` atau `pdo_sqlite`)
- **Composer** 2.x
- **MySQL/MariaDB** (misalnya XAMPP) atau **SQLite**
- Browser modern; **Postman** (opsional, untuk menguji API)
- Node.js/npm **tidak diperlukan** — frontend tidak memakai build tool

## Instalasi & Konfigurasi

### 1. Pasang dependensi PHP

```bash
composer install
```

### 2. Siapkan environment & kunci aplikasi

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

- `key:generate` mengisi `APP_KEY`.
- `jwt:secret` mengisi `JWT_SECRET` — **wajib** agar autentikasi JWT berjalan.

### 3. Sesuaikan variabel `.env`

| Variabel | Nilai demo | Keterangan |
|---|---|---|
| `APP_URL` | `http://127.0.0.1:8000` | Alamat server; dipakai untuk `<meta name="api-base-url">` dan URL thumbnail. Samakan dengan host/port yang dipakai. |
| `DB_CONNECTION` | `mysql` | Ganti `sqlite` untuk memakai SQLite |
| `DB_HOST` | `127.0.0.1` | Host database MySQL |
| `DB_PORT` | `3306` | Port database MySQL |
| `DB_DATABASE` | `flipplay` | Nama database (SQLite: `database/database.sqlite`) |
| `DB_USERNAME` | `root` | User database (default XAMPP) |
| `DB_PASSWORD` | *(kosong)* | Password database (default XAMPP kosong) |
| `JWT_SECRET` | *(diisi otomatis)* | Hasil `php artisan jwt:secret` |

### 4. Siapkan database

**Opsi A — MySQL/XAMPP (default):** buat database `flipplay`:

```bash
mysql -uroot -e "CREATE DATABASE flipplay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Pastikan `DB_CONNECTION=mysql`, `DB_DATABASE=flipplay`, `DB_USERNAME=root`, `DB_PASSWORD=` sesuai pengaturan Anda.

**Opsi B — SQLite (tanpa server database):** ubah `.env` menjadi `DB_CONNECTION=sqlite` dan `DB_DATABASE=database/database.sqlite` (baris MySQL tidak dipakai), lalu pastikan filenya ada:

```bash
touch database/database.sqlite
```

> File `database/database.sqlite` **tidak disertakan** di repo (diabaikan `.gitignore`); buat file kosong dengan perintah di atas sebelum menjalankan migrasi.

### 5. Migrasi, seeder, dan storage link

```bash
php artisan migrate:fresh --seed
php artisan storage:link
```

- `migrate:fresh --seed` membuat tabel `users`, `media`, `media_user`, `recently_viewed_media`, dll. serta mengisi 2 akun demo dan 6 media contoh.
- Jika proyek sudah pernah terpasang dan berisi data, cukup jalankan `php artisan migrate` untuk menambahkan tabel riwayat tanpa menghapus data lama.
- `storage:link` **wajib** agar URL thumbnail (`thumbnail_url`) dapat dibuka dari browser.

## Menjalankan Proyek

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

| Bagian | URL |
|---|---|
| Frontend katalog | `http://127.0.0.1:8000/` |
| Creator Studio (dijaga role) | `http://127.0.0.1:8000/creator` |
| Base URL API | `http://127.0.0.1:8000/api` |

Catatan:

- Frontend dan API berjalan di alamat yang sama.
- `<meta name="api-base-url">` diisi dari `APP_URL` di `.env`; jika memakai port lain, ubah `APP_URL` agar frontend memanggil API yang benar.
- Semua request API mengirim header `Accept: application/json`; route terproteksi menambah `Authorization: Bearer <access_token>`.
- `API_BASE_URL` + satu fungsi `apiFetch()` terpusat ada di `public/js/flipplay.js`.

### Akun Demo (dari seeder)

| Email | Password | Role |
|---|---|---|
| `creator@flipplay.test` | `password` | `creator` |
| `user@flipplay.test` | `password` | `user` |

Akun `creator` **hanya** dibuat oleh seeder; register selalu menghasilkan role `user`.

## Daftar Fitur & Cara Penggunaan

### 1. Autentikasi JWT

| Fitur | Endpoint | Cara pakai |
|---|---|---|
| Daftar akun | `POST /api/auth/register` | **UI:** buka `/` → klik **Daftar** → isi nama, email, password (min. 8 karakter) → akun dibuat dengan role `user`, lalu diarahkan ke halaman login. **API:** kirim JSON `{"name":"Budi","email":"budi@example.com","password":"rahasia123"}` → `201` + `access_token`. Email duplikat / password < 8 → `422`. |
| Login | `POST /api/auth/login` | **UI:** menu **Login** → isi email & password → masuk ke katalog. **API:** `200` + `access_token` + data `user`. Frontend menyimpan token, role, dan nama di `localStorage` (`flipplay_token`, `flipplay_role`, `flipplay_user`). Password salah → `401`. |
| Profil pengguna login | `GET /api/auth/me` | Kirim header `Authorization: Bearer <access_token>` → data pengguna yang sedang login. Tanpa token → `401`. |
| Logout | `POST /api/auth/logout` | **UI:** klik tombol **Logout** → token dicabut di server dan sesi `localStorage` dihapus. Token yang sudah logout dipakai lagi → `401` (blacklist JWT). |

Contoh login lewat terminal:

```bash
curl -s -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"creator@flipplay.test","password":"password"}'
```

### 2. Katalog Media (publik)

- **UI:** halaman utama `/` menampilkan katalog dari `GET /api/media` (thumbnail, judul, jenis, genre, tahun, rating) beserta status "Memuat konten...".
- **Daftar + pencarian + filter** (`GET /api/media`): tanpa parameter → semua media (terbaru dulu). Query string opsional:
  - `?search=titan` → cari judul yang mengandung kata tersebut
  - `?type=anime` → filter jenis: `anime`, `manga`, `drama`, atau `light_novel`

  ```bash
  curl -s "http://127.0.0.1:8000/api/media?search=titan&type=anime" -H "Accept: application/json"
  ```
- **Detail** (`GET /api/media/{media}`): menampilkan satu media beserta array `users` (pengguna yang menyimpannya). Contoh: `GET /api/media/1`. ID tidak ada → `404`.
- Pencarian/filter dapat dicoba lewat URL API di atas atau Postman folder **2. Public Routes**.

### 3. Koleksi Pengguna (relasi many-to-many)

| Method | Endpoint | Auth | Fungsi |
|---|---|---|---|
| `GET` | `/api/users` | Publik | Daftar pengguna beserta koleksinya (`User::with('media')`) |
| `GET` | `/api/users/{user}/media` | Publik | Koleksi media milik seorang pengguna |
| `POST` | `/api/users/{user}/media/{media}` | Bearer | **Attach** — tambah media ke koleksi (`201`); duplikat → `422` |
| `DELETE` | `/api/users/{user}/media/{media}` | Bearer | **Detach** — hapus dari koleksi (`204`); bukan anggota → `404` |

Cara pakai: login dulu untuk mendapatkan token, lalu jalankan folder **7. Koleksi Pengguna (protected)** di Postman, atau lewat curl:

```bash
curl -s -X POST http://127.0.0.1:8000/api/users/2/media/1 \
  -H "Accept: application/json" -H "Authorization: Bearer <token_user>"
```

Contoh di atas menambahkan media id `1` ke koleksi user id `2` (data seeder). Ganti kedua ID sesuai data Anda.

### 4. Role-Based Access Control (RBAC)

- Role yang tersedia: `user` (default semua akun hasil register) dan `creator` (hanya dari seeder).
- Middleware: `auth:api` (wajib token JWT) dan `role:creator` (`app/Http/Middleware/EnsureRole.php`).

| Akses | Contoh endpoint | Tanpa token | Role `user` | Role `creator` |
|---|---|---|---|---|
| Publik | `GET /api/media`, `GET /api/users` | `200` | `200` | `200` |
| Protected | `GET /api/auth/me`, `POST /api/auth/logout`, attach/detach koleksi | `401` | `200`/`201`/`204` | `200`/`201`/`204` |
| Creator-only | `/api/creator/media...`, `POST/PUT/DELETE /api/media...` | `401` | `403` | `200`/`201`/`204` |

Cara uji:

- **Postman:** jalankan folder **3. RBAC (401 / 403)**.
- **UI:** login sebagai `user@flipplay.test` → menu **Creator Studio** tidak muncul; buka `/creator` langsung → dialihkan ke halaman login dengan pesan akses ditolak. Login sebagai `creator@flipplay.test` → menu Creator Studio muncul.

### 5. Creator Studio & Upload Thumbnail (role `creator`)

**Lewat UI:**

1. Login sebagai `creator@flipplay.test` / `password`.
2. Klik menu **Creator Studio** (atau buka `http://127.0.0.1:8000/creator`).
3. Isi form **Tambah Konten**: Judul, Jenis, Genre, Tahun, Rating, dan Thumbnail (opsional), lalu klik **Simpan Konten**.
4. Jika input tidak valid, pesan error tampil di bawah field terkait (mis. "Judul media wajib diisi.", "Rating maksimal 10.", "Ukuran thumbnail maksimal 2 MB.").
5. Thumbnail dikirim lewat `FormData` (multipart); gambar tampil dari `thumbnail_url` setelah tersimpan.
6. Klik tombol **Ubah** pada kartu konten untuk mengedit; klik **Batal Ubah** untuk membatalkan.

**Lewat API** — semua butuh header `Authorization: Bearer <token_creator>`:

| Method | Endpoint | Fungsi | Status |
|---|---|---|---|
| `GET` | `/api/creator/media` | Daftar konten | `200` |
| `POST` | `/api/creator/media` | Tambah konten + upload `thumbnail` | `201` / `422` |
| `GET` | `/api/creator/media/{media}` | Detail konten | `200` / `404` |
| `PUT`/`PATCH` | `/api/creator/media/{media}` | Ubah konten / ganti `thumbnail` | `200` / `404` / `422` |
| `DELETE` | `/api/creator/media/{media}` | Hapus konten + file thumbnail | `204` / `404` |

Aturan field saat tambah/ubah:

- Wajib: `title` (unik), `type` (`anime`/`manga`/`drama`/`light_novel`), `genre`, `year` (1900–2100), `rating` (0–10).
- Opsional: `episodes`, `studio`, `chapters`, `volumes`, `author`, `network`, `country`, `status` (`ongoing`/`completed`/`hiatus`), `thumbnail`.
- `thumbnail`: `jpg`, `jpeg`, `png`, `webp`, gambar valid, maksimal **2048 KB (2 MB)**, dikirim sebagai `multipart/form-data` (jangan set `Content-Type` manual).
- File disimpan di disk `public` (`storage/app/public/thumbnails`); path file disajikan sebagai `thumbnail_url`. Mengganti thumbnail menghapus file lama; menghapus konten menghapus filenya.
- Untuk update multipart (mengganti thumbnail), gunakan `POST` + field `_method=PUT` seperti pada Postman folder **4. Creator Studio + Upload** dan test otomatis.
- Endpoint tulis lama Modul 4 (`POST/PUT/PATCH/DELETE /api/media...`) tetap tersedia dan kini juga dibatasi `role:creator`.

### 6. Integrasi Frontend (Modul 6)

- File: `resources/views/flipplay.blade.php` (UI), `public/js/flipplay.js` (logika), `public/css/flipplay.css` (gaya).
- Routing hash sederhana: `#/` (katalog), `#/media/{id}` (detail), `#/recently-viewed` (riwayat), `#/login`, `#/register`, `#/creator`; URL langsung `/creator` juga didukung.
- Semua request lewat `apiFetch()`: menambah `Accept: application/json`, menyisipkan `Authorization: Bearer` dari `localStorage`, dan mengirim `FormData` tanpa header manual.
- Error validasi `422` ditampilkan per field; `401` (token hilang/kedaluwarsa) mengosongkan sesi dan mengarahkan kembali ke halaman login dengan pesan "Sesi berakhir..."; `403` menampilkan pesan akses ditolak.
- Tombol menampilkan status sibuk ("Memproses...", "Menyimpan...") dan status muat data ("Memuat konten...").
- Halaman detail (`#/media/{id}`) dapat dibuka semua pengunjung. Jika pengguna sedang login, frontend otomatis memanggil `POST /api/recently-viewed/{media}` setelah detail berhasil dimuat, tanpa tombol atau input tambahan. Menu **Riwayat** hanya tampil untuk pengguna login.

**Alur demo Modul 6:**

1. Register akun baru (role `user`) → login → token & role tersimpan di `localStorage`.
2. Halaman utama menampilkan katalog dari `GET /api/media`; menu Creator Studio **tidak** ditampilkan ke `user`.
3. Buka `/creator` langsung sebagai `user` atau tanpa login → dialihkan ke halaman login.
4. Login sebagai `creator` → menu Creator Studio muncul.
5. Tambah konten lewat form; input tidak valid → error validasi tampil per field.
6. Unggah `thumbnail` via `FormData`; gambar ditampilkan dari `thumbnail_url` respons API.
7. Ubah konten melalui tombol **Ubah** pada daftar konten.
8. Hapus token dari DevTools lalu lakukan aksi protected → `401`, kembali ke login dengan pesan sesi berakhir.
9. Login kembali lalu logout → token dicabut di server (`POST /api/auth/logout`) dan dihapus dari client.

### 7. Recently Viewed (Riwayat Kunjungan)

Fitur ini mencatat kunjungan pengguna login ke halaman detail media dan menampilkannya kembali berdasarkan waktu kunjungan terakhir.

| Method | Endpoint | Auth | Fungsi | Status |
|---|---|---|---|---|
| `GET` | `/api/recently-viewed` | Bearer | Daftar riwayat milik pengguna login, terbaru ke terlama | `200` |
| `POST` | `/api/recently-viewed/{media}` | Bearer | Mencatat atau memperbarui kunjungan media | `200` / `404` |
| `DELETE` | `/api/recently-viewed/{media}` | Bearer | Menghapus media tertentu dari riwayat sendiri | `204` / `404` |

Aturan yang diterapkan:

- Satu tabel baru `recently_viewed_media` berisi `id`, `user_id` (FK `users`), `media_id` (FK `media`), dan `visited_at`. Kedua FK memakai cascade delete.
- Kombinasi `(user_id, media_id)` unik. Kunjungan ulang memperbarui `visited_at` lewat upsert atomik sehingga media tetap satu baris dan naik ke urutan teratas.
- `visited_at` selalu dibuat backend memakai timestamp server dengan presisi mikrodetik; data `user_id`/`visited_at` dari request diabaikan. Respons memakai format ISO 8601.
- Identitas pengguna selalu diambil dari token JWT. Tidak ada parameter `user_id` pada endpoint; daftar dan penghapusan dibatasi ke pemilik token. Percobaan menghapus riwayat pengguna lain menghasilkan `404`.
- Backend mengurutkan `visited_at DESC, id DESC` dan melakukan eager loading media; frontend tidak melakukan pengurutan atau deduplikasi.
- Tamu tetap dapat membuka halaman detail, tetapi kunjungan tidak dicatat. Kunjungan hanya tercatat untuk pengguna terautentikasi (role `user` maupun `creator`).
- Semua jenis media (`anime`, `manga`, `drama`, `light_novel`) dapat dicatat sebagai aktivitas kunjungan. Media yang tidak ada menghasilkan `404`.
- Respons riwayat: `{"data":[{"id":1,"visited_at":"2026-12-31T10:15:30.123456Z","media":{...}}]}`. Tombol **Hapus** di UI memanggil endpoint `DELETE` dan menghapus item dari daftar setelah respons `204`.

**Cara mencoba lewat UI:**

1. Login sebagai `user@flipplay.test` / `password`.
2. Klik salah satu kartu di katalog untuk membuka halaman detail. Tidak perlu menekan tombol apa pun; kunjungan langsung tercatat.
3. Klik menu **Riwayat** untuk melihat media beserta waktu kunjungan terakhir (format waktu lokal browser).
4. Buka media lain, lalu buka kembali media pertama. Media pertama akan kembali ke urutan teratas tanpa baris duplikat.
5. Klik **Hapus** pada salah satu item. Item hilang dari daftar; jika dikunjungi lagi, item muncul kembali dengan waktu terbaru.
6. Login dengan akun lain atau buka detail sebagai tamu untuk memastikan riwayat tidak tercampur dan tamu tidak dicatat.

**Cara mencoba lewat Postman/curl:** jalankan folder **8. Recently Viewed (protected)** pada koleksi Postman, atau contoh berikut dengan `<token_user>`:

```bash
curl -s -X POST http://127.0.0.1:8000/api/recently-viewed/1 \
  -H "Accept: application/json" -H "Authorization: Bearer <token_user>"
curl -s http://127.0.0.1:8000/api/recently-viewed \
  -H "Accept: application/json" -H "Authorization: Bearer <token_user>"
curl -s -X DELETE http://127.0.0.1:8000/api/recently-viewed/1 \
  -H "Accept: application/json" -H "Authorization: Bearer <token_user>"
```

### 8. Pengujian

- **Uji otomatis (PHPUnit):**

  ```bash
  php artisan test
  ```

  Hasil: **30 passed (148 assertions)** — mencakup autentikasi JWT, RBAC, Creator Studio, upload thumbnail, endpoint lama Modul 4, serta Recently Viewed (autentikasi, upsert tanpa duplikat, urutan terbaru, waktu server, keempat jenis media, isolasi pengguna, penghapusan, validasi media, dan cascade).

- **Uji manual (Postman):** Import `postman/FlipPlay.postman_collection.json` → jalankan folder **berurutan 1 → 9** lewat Collection Runner. Request login otomatis mengisi variabel `creator_token` dan `user_token`; folder Recently Viewed membuat akun kedua otomatis untuk menguji isolasi. File upload dibaca dari `postman/fixtures/` (thumbnail valid, PDF tidak valid, gambar > 2 MB). Hasil terakhir (Newman): **56 request, 85 assertion, 0 gagal**.

- **Verifikasi route:**

  ```bash
  php artisan route:list --except-vendor
  ```

  Menampilkan 21 endpoint API + 2 halaman web (`/` dan `/creator`).

## Ringkasan Status Code

| Code | Arti | Penyebab |
|---|---|---|
| `200` | OK | GET / PUT / PATCH sukses, termasuk mencatat kunjungan (`POST /api/recently-viewed/{media}`) |
| `201` | Created | Register, POST media/konten, attach koleksi sukses |
| `204` | No Content | DELETE sukses (hapus media/konten, detach koleksi, hapus riwayat kunjungan) |
| `401` | Unauthorized | Tanpa token, token salah/kedaluwarsa, atau token sudah di-logout |
| `403` | Forbidden | Role `user` mengakses endpoint khusus `creator` |
| `404` | Not Found | ID tidak ada, media bukan anggota koleksi, atau media tidak ada di riwayat pengguna |
| `422` | Unprocessable Entity | Validasi gagal (termasuk error per field) |

## Struktur Folder

```text
flipplay/
├── app/Http/Controllers/{AuthController,MediaController,CollectionController,RecentlyViewedController}.php
├── app/Http/Middleware/EnsureRole.php          # role:creator
├── app/Http/Requests/{RegisterRequest,LoginRequest,StoreMediaRequest,UpdateMediaRequest}.php
├── app/Http/Resources/{MediaResource,UserResource,RecentlyViewedResource}.php
├── app/Models/{User,Media,RecentlyViewedMedia}.php
├── config/jwt.php                              # konfigurasi JWT
├── database/migrations/                        # users(role), media, media_user, recently_viewed_media
├── database/seeders/DatabaseSeeder.php         # akun user & creator + 6 media contoh
├── public/css/flipplay.css
├── public/js/flipplay.js                       # apiFetch, auth, guard, detail, riwayat, FormData
├── resources/views/flipplay.blade.php          # UI frontend (katalog, detail, riwayat, creator)
├── routes/{api,web}.php                        # API + / dan /creator
├── postman/FlipPlay.postman_collection.json    # 56 request pengujian API
├── postman/fixtures/                           # file uji upload
├── tests/Feature/{AuthTest,CreatorStudioTest,ExampleTest,RecentlyViewedTest}.php
├── README.md                                   # dokumentasi ini
├── TABEL-ENDPOINT.md                           # daftar lengkap endpoint
└── DOKUMENTASI-6-KETENTUAN.md                  # pemetaan ketentuan demo Modul 4
```

## Dokumentasi Tambahan

- Daftar lengkap endpoint (Method, Endpoint, Auth, Role, Deskripsi): [`TABEL-ENDPOINT.md`](TABEL-ENDPOINT.md)
- Pemetaan ketentuan demo Modul 4 dan lokasi kodenya: [`DOKUMENTASI-6-KETENTUAN.md`](DOKUMENTASI-6-KETENTUAN.md)
- Panduan Postman (Modul 5): [`postman/README.md`](postman/README.md)
