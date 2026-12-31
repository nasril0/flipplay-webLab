# Tabel Endpoint API — FlipPlay (Modul 4–6)

Base URL: `http://127.0.0.1:8000/api`
Header wajib: `Accept: application/json`; untuk protected route tambahkan `Authorization: Bearer <access_token>`.
Body POST/PUT/PATCH JSON, kecuali endpoint upload yang memakai `multipart/form-data` (`FormData`).

## Daftar Endpoint

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/api/auth/register` | Tidak | – | Daftar akun baru (role selalu `user`), mengembalikan token JWT |
| POST | `/api/auth/login` | Tidak | – | Login, mengembalikan token JWT + data pengguna |
| GET | `/api/media` | Tidak | – | Daftar media (+ filter `?search=`, `?type=`) |
| GET | `/api/media/{media}` | Tidak | – | Detail media beserta pengguna yang menyimpannya |
| GET | `/api/users` | Tidak | – | Daftar pengguna + koleksi media (`whenLoaded`) |
| GET | `/api/users/{user}/media` | Tidak | – | Koleksi media milik pengguna |
| POST | `/api/auth/logout` | Ya (Bearer) | `user`, `creator` | Mencabut token (blacklist JWT) |
| GET | `/api/auth/me` | Ya (Bearer) | `user`, `creator` | Profil pengguna yang sedang login |
| POST | `/api/users/{user}/media/{media}` | Ya (Bearer) | `user`, `creator` | Tambah media ke koleksi (attach tabel pivot) |
| DELETE | `/api/users/{user}/media/{media}` | Ya (Bearer) | `user`, `creator` | Hapus media dari koleksi (detach tabel pivot) |
| GET | `/api/recently-viewed` | Ya (Bearer) | `user`, `creator` | Riwayat kunjungan milik pengguna login, terbaru ke terlama |
| POST | `/api/recently-viewed/{media}` | Ya (Bearer) | `user`, `creator` | Catat kunjungan media (upsert; waktu dari server) |
| DELETE | `/api/recently-viewed/{media}` | Ya (Bearer) | `user`, `creator` | Hapus media tertentu dari riwayat milik pengguna login |
| GET | `/api/creator/media` | Ya (Bearer) | `creator` | Daftar konten Creator Studio |
| POST | `/api/creator/media` | Ya (Bearer) | `creator` | Tambah konten + upload `thumbnail` (`FormData`) |
| GET | `/api/creator/media/{media}` | Ya (Bearer) | `creator` | Detail konten Creator Studio |
| PUT/PATCH | `/api/creator/media/{media}` | Ya (Bearer) | `creator` | Ubah konten / ganti `thumbnail` |
| DELETE | `/api/creator/media/{media}` | Ya (Bearer) | `creator` | Hapus konten beserta file `thumbnail` |
| POST | `/api/media` | Ya (Bearer) | `creator` | Tambah media (endpoint tulis Modul 4, kini dibatasi role) |
| PUT/PATCH | `/api/media/{media}` | Ya (Bearer) | `creator` | Ubah media (endpoint tulis Modul 4, kini dibatasi role) |
| DELETE | `/api/media/{media}` | Ya (Bearer) | `creator` | Hapus media (endpoint tulis Modul 4, kini dibatasi role) |

Verifikasi daftar route: `php artisan route:list`.

## Status Code

| Code | Arti | Penyebab |
|---|---|---|
| 200 | OK | GET / PUT / PATCH sukses, termasuk mencatat kunjungan (`POST /api/recently-viewed/{media}`) |
| 201 | Created | Register, POST media/konten, attach koleksi sukses |
| 204 | No Content | DELETE sukses (termasuk hapus riwayat) |
| 401 | Unauthorized | Tanpa token, token salah/kedaluwarsa, atau token sudah di-logout |
| 403 | Forbidden | Role `user` mengakses endpoint `creator` |
| 404 | Not Found | ID tidak ada, bukan anggota koleksi, atau media tidak ada di riwayat pengguna |
| 422 | Unprocessable Entity | Validasi gagal (termasuk error per field) |

## Aturan Recently Viewed

- Tabel `recently_viewed_media` menyimpan `id`, `user_id` (FK `users`), `media_id` (FK `media`), dan `visited_at`; kombinasi `(user_id, media_id)` unik dan kedua FK memakai cascade delete.
- `POST /api/recently-viewed/{media}` tidak membutuhkan body. Waktu kunjungan selalu dibuat backend; `user_id` diambil dari token. Kunjungan ulang hanya memperbarui `visited_at` sehingga tidak ada duplikasi dan media naik ke urutan teratas.
- `GET /api/recently-viewed` hanya mengembalikan riwayat pengguna login, diurutkan `visited_at DESC` lalu `id DESC`.
- `DELETE /api/recently-viewed/{media}` hanya menghapus baris milik pengguna login. Media yang tidak ada di riwayat sendiri menghasilkan `404`, termasuk riwayat milik pengguna lain.
- Semua jenis media (`anime`, `manga`, `drama`, `light_novel`) dapat dicatat sebagai kunjungan. Tamu boleh membuka detail media, tetapi kunjungan hanya dicatat untuk pengguna terautentikasi.
- Respons daftar: `{"data":[{"id":1,"visited_at":"2026-12-31T10:15:30.123456Z","media":{...}}]}`.

## Aturan Upload `thumbnail`

- Field: `thumbnail`, kirim lewat `FormData` (**jangan** set `Content-Type` manual)
- Tipe: `jpg`, `jpeg`, `png`, `webp` (gambar valid), maksimal **2048 KB**
- Disk: `public` (`storage/app/public/thumbnails`), diakses lewat `thumbnail_url` pada respons
- `php artisan storage:link` wajib dijalankan agar URL publik dapat dibuka

## Contoh Error Validasi (422)

| Skenario | Field | Pesan |
|---|---|---|
| Judul kosong | `title` | "Judul media wajib diisi." |
| Judul duplikat | `title` | "Judul media sudah ada di katalog FlipPlay." |
| Rating > 10 | `rating` | "Rating maksimal 10." |
| Tahun kosong | `year` | "Tahun rilis wajib diisi." |
| Jenis tidak valid | `type` | "Jenis media harus anime, manga, drama, atau light_novel." |
| File bukan gambar / > 2 MB | `thumbnail` | "Thumbnail harus berupa gambar." / "Ukuran thumbnail maksimal 2 MB." |
| Attach duplikat | – | "Media '...' sudah ada di koleksi ..." |
