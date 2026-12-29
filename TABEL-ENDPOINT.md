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
| 200 | OK | GET / PUT / PATCH sukses |
| 201 | Created | Register, POST media/konten, attach koleksi sukses |
| 204 | No Content | DELETE sukses |
| 401 | Unauthorized | Tanpa token, token salah/kedaluwarsa, atau token sudah di-logout |
| 403 | Forbidden | Role `user` mengakses endpoint `creator` |
| 404 | Not Found | ID tidak ada / bukan anggota koleksi |
| 422 | Unprocessable Entity | Validasi gagal (termasuk error per field) |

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
