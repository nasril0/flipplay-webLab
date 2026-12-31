# FlipPlay API — Modul 5–6 + Recently Viewed (JWT, RBAC, Creator Studio, Upload, Riwayat)

Koleksi Postman: `FlipPlay.postman_collection.json`
Fixture upload: folder `fixtures/` (thumbnail valid, PDF tidak valid, gambar > 2 MB).

## 1. Menyiapkan aplikasi

```bash
cp .env.example .env          # bila .env belum ada
php artisan key:generate
php artisan jwt:secret        # membuat JWT_SECRET
php artisan migrate:fresh --seed
php artisan storage:link      # agar URL /storage/... dapat diakses
php artisan serve --host=127.0.0.1 --port=8000
```

Pastikan `.env` berisi `APP_URL=http://127.0.0.1:8000`.

## 2. Akun demo (dari seeder)

| Email | Password | Role |
|---|---|---|
| `creator@flipplay.test` | `password` | creator |
| `user@flipplay.test` | `password` | user |

Akun creator **hanya** dibuat oleh seeder, tidak pernah lewat endpoint register.

## 3. Import & jalankan koleksi

1. Postman → Import → pilih `postman/FlipPlay.postman_collection.json`.
2. Jalankan folder **berurutan 1 → 9** (Collection Runner). Request login akan
   mengisi variabel `creator_token` dan `user_token` otomatis.
3. Untuk request upload, Postman membaca file dari `postman/fixtures/`.
4. Folder 8 menguji Recently Viewed: mencatat kunjungan, kunjungan ulang tanpa
   duplikat, urutan terbaru, isolasi dua pengguna, penghapusan, dan akses tanpa
   token. Folder ini membuat akun kedua secara otomatis dan membersihkan
   riwayat uji di akhir.
5. Folder 9 menguji blacklist: token yang sudah logout harus ditolak 401.

Hasil uji otomatis terakhir (Newman): **56 request, 85 assertion, 0 gagal**.

## 4. Peta endpoint

### Public (tanpa token)
| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/api/auth/register` | Daftar akun; role selalu `user` |
| POST | `/api/auth/login` | Mendapatkan token JWT |
| GET | `/api/media` | Daftar media (bisa `?search=` & `?type=`) |
| GET | `/api/media/{media}` | Detail media |
| GET | `/api/users` | Daftar pengguna |
| GET | `/api/users/{user}/media` | Koleksi media pengguna |

### Protected — `auth:api`
| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/api/auth/logout` | Cabut token (blacklist JWT) |
| GET | `/api/auth/me` | Profil pengguna login |
| POST | `/api/users/{user}/media/{media}` | Tambah media ke koleksi |
| DELETE | `/api/users/{user}/media/{media}` | Hapus media dari koleksi |
| GET | `/api/recently-viewed` | Daftar riwayat kunjungan milik pengguna login |
| POST | `/api/recently-viewed/{media}` | Catat kunjungan (upsert, waktu dari server) |
| DELETE | `/api/recently-viewed/{media}` | Hapus media dari riwayat sendiri |

### Creator Studio — `auth:api` + `role:creator`
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/creator/media` | Daftar konten |
| POST | `/api/creator/media` | Tambah konten + upload `thumbnail` |
| GET | `/api/creator/media/{media}` | Detail konten |
| PUT/PATCH | `/api/creator/media/{media}` | Perbarui konten/thumbnail |
| DELETE | `/api/creator/media/{media}` | Hapus konten + file thumbnail |

Endpoint tulis lama Modul 4 (`POST/PUT/DELETE /api/media`) tetap tersedia dan
kini juga dibatasi `role:creator` agar tidak menjadi celah bypass RBAC.
Role `user` menerima **403 Forbidden**; tanpa token menerima **401 Unauthorized**.

## 5. Aturan upload

- Field: `thumbnail`
- Tipe: `jpg`, `jpeg`, `png`, `webp` (wajib gambar valid)
- Ukuran maksimal: **2048 KB (2 MB)**
- Disimpan di disk `public` (`storage/app/public/thumbnails`)
- Respons menyertakan `thumbnail_url` yang dapat langsung dibuka

## 6. Catatan database

Database aktif mengikuti `.env` (default demo: MySQL/XAMPP, database `flipplay`).
Untuk memakai SQLite cadangan: ubah `DB_CONNECTION=sqlite` dan
`DB_DATABASE=database/database.sqlite` di `.env`, lalu jalankan
`php artisan migrate:fresh --seed` (JWT_SECRET tetap).
