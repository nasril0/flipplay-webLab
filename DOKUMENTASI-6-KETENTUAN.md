# Dokumentasi 6 Ketentuan Demo — FlipPlay REST API (Laravel 12)

File ini menjelaskan **letak kode** dan **fungsi** dari setiap ketentuan demo Modul 4.
Untuk autentikasi JWT, RBAC, Creator Studio, upload (Modul 5) dan integrasi frontend (Modul 6),
lihat `TABEL-ENDPOINT.md`, `postman/README.md`, dan `README.md`.

---

## 1. CRUD API lengkap (index, show, store, update, destroy) dengan status code tepat

**Letak:** `app/Http/Controllers/MediaController.php`

| Method | Fungsi | Endpoint | Status Code |
|---|---|---|---|
| `index()` | Menampilkan daftar media + filter `?search=` & `?type=` | `GET /api/media` | 200 |
| `show()` | Detail satu media + relasi pengguna pemiliknya | `GET /api/media/{media}` | 200 / 404 |
| `store()` | Menambah media baru dari input valid | `POST /api/media` | **201** Created |
| `update()` | Memperbarui data media | `PUT/PATCH /api/media/{media}` | 200 / 404 |
| `destroy()` | Menghapus media | `DELETE /api/media/{media}` | **204** No Content / 404 |

**Fungsi:** Menerapkan standar REST — `200` OK, `201` Created, `204` No Content,
`404` Not Found (media tidak ada, otomatis lewat route model binding),
`422` Unprocessable Entity (validasi gagal).

**Routing:** `routes/api.php` — route baca `media` bersifat publik, route tulis
`POST/PUT/PATCH/DELETE /api/media` dibatasi `role:creator` (Modul 5), dan
`Route::apiResource('creator/media', MediaController::class)` melayani Creator Studio.
Total 21 endpoint API terverifikasi lewat `php artisan route:list` (termasuk 3 endpoint Recently Viewed yang dijelaskan di README).

---

## 2. Eloquent Relationship (migration, relasi antar entitas, eager loading)

**Letak:**

| Komponen | File | Letak di kode |
|---|---|---|
| Tabel `media` | `database/migrations/2026_01_01_000001_create_media_table.php` | `up()` → `Schema::create('media', ...)` |
| Pivot `media_user` (FK + unique) | `database/migrations/2026_01_01_000002_create_media_user_table.php` | `up()` → `foreignId(...)->constrained()->cascadeOnDelete()` + `unique(['user_id', 'media_id'])` |
| Relasi `Media → User` | `app/Models/Media.php` | method `users()` → `belongsToMany(User::class)` |
| Relasi `User → Media` | `app/Models/User.php` | method `media()` → `belongsToMany(Media::class)` |
| Eager loading | `app/Http/Controllers/CollectionController.php` | `users()` → `User::with('media')` |
| Lazy/explicit load | `app/Http/Controllers/MediaController.php` | `show()` → `$media->load('users')` |

**Fungsi:**
- **Migration** mendefinisikan struktur tabel: `media_user` punya
  `foreignId(...)->constrained()->cascadeOnDelete()` (FK) dan
  `unique(['user_id','media_id'])` (satu user tidak boleh punya media sama dua kali).
- **`belongsToMany()`** merepresentasikan koleksi media milik pengguna (relasi many-to-many).
- **Eager loading** `User::with('media')` mencegah query N+1 saat daftar user.

---

## 3. Form Request Validation & penanganan error 422

**Letak:**

| File | Fungsi |
|---|---|
| `app/Http/Requests/StoreMediaRequest.php` | Validasi **POST** di `rules()`, pesan Bahasa Indonesia di `messages()` |
| `app/Http/Requests/UpdateMediaRequest.php` | Validasi **PUT/PATCH** di `rules()` (`sometimes` + unique mengabaikan record sendiri) |

**Fungsi:**
- `StoreMediaRequest`: `title` → `required|string|unique:media,title`
  (judul wajib diisi & tidak duplikat), `type` → `in:anime,manga,drama,light_novel`,
  `rating` → `numeric|min:0|max:10`, `thumbnail` → `image|mimes:jpg,jpeg,png,webp|max:2048`.
- `UpdateMediaRequest`: `Rule::unique('media','title')->ignore($this->route('media'))`
  — unik kecuali record itu sendiri.
- `messages()` memberi pesan error Bahasa Indonesia.
- **Hasil:** input gagal → response **422** `{"message": "...", "errors": {...}}`.

---

## 4. API Resource (format response konsisten, termasuk whenLoaded)

**Letak:**

| File | Fungsi |
|---|---|
| `app/Http/Resources/MediaResource.php` | Format JSON media di `toArray()` (termasuk `thumbnail_url`) |
| `app/Http/Resources/UserResource.php` | Format JSON user di `toArray()` |

**Fungsi:**
- Response resource (media & user) terbungkus konsisten `{"data": ...}`.
- `whenLoaded('users')` di `MediaResource::toArray()` dan `whenLoaded('media')`
  di `UserResource::toArray()`: relasi **hanya muncul bila dimuat** —
  contoh `GET /api/media/1` menampilkan array `users`, sedangkan
  `GET /api/media` tidak (lebih hemat query).

---

## 5. Custom action di luar CRUD standar (attach/detach relasi)

**Letak:** `app/Http/Controllers/CollectionController.php`

| Method | Endpoint | Fungsi |
|---|---|---|
| `users()` | `GET /api/users` | Daftar user + koleksinya |
| `index()` | `GET /api/users/{user}/media` | Koleksi media milik user |
| `store()` | `POST /api/users/{user}/media/{media}` | **attach** — tambah media ke koleksi (`201`); duplikat → `422` |
| `destroy()` | `DELETE /api/users/{user}/media/{media}` | **detach** — hapus dari koleksi (`204`); bukan anggota → `404` |

**Fungsi:**
- `attach()`/`detach()` **mengubah tabel pivot `media_user`** — perubahan relasi antar entitas.
- Endpoint `store()` dan `destroy()` berada di grup middleware `auth:api` (wajib token JWT).
- Duplikat → **422** `"Media '...' sudah ada di koleksi ..."`; media/user tidak ada → **404**.

---

## 6. Pengujian endpoint — happy path & failure path (Postman)

**Letak:**

| File | Fungsi |
|---|---|
| `postman/FlipPlay.postman_collection.json` | Koleksi 56 request siap import (Modul 4–6 + Recently Viewed) |
| `postman/fixtures/` | File uji upload (thumbnail valid, PDF tidak valid, gambar > 2 MB) |
| `README.md` (bagian Pengujian) | Cara menjalankan PHPUnit & Postman beserta hasilnya (30 test / 148 assertion; 56 request / 85 assertion) |

**Fungsi:** Menyediakan seluruh skenario uji sekali jalan di Postman:

| Kategori | Skenario | Ekspektasi |
|---|---|---|
| Happy path | store valid, index, show, update, attach, detach, search | 200/201/204 |
| Failure path | judul kosong, judul duplikat, rating > 10, type invalid | 422 |
| Failure path | media 999, user 999, detach bukan anggota | 404 |
| Failure path | attach media dua kali | 422 |

**Cara pakai:** Postman → Import → pilih file tersebut → jalankan folder berurutan 1 → 9.

---

## Peta cepat

```text
flipplay/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── MediaController.php        ← Ketentuan 1 (CRUD + status code)
│   │   │   └── CollectionController.php   ← Ketentuan 2 (eager load) & 5 (attach/detach)
│   │   ├── Requests/
│   │   │   ├── StoreMediaRequest.php      ← Ketentuan 3 (validasi POST)
│   │   │   └── UpdateMediaRequest.php     ← Ketentuan 3 (validasi PUT/PATCH)
│   │   └── Resources/
│   │       ├── MediaResource.php          ← Ketentuan 4 (whenLoaded 'users')
│   │       └── UserResource.php           ← Ketentuan 4 (whenLoaded 'media')
│   └── Models/
│       ├── Media.php                      ← Ketentuan 2 (belongsToMany)
│       └── User.php                       ← Ketentuan 2 (belongsToMany)
├── database/migrations/
│   ├── 2026_01_01_000001_create_media_table.php       ← Ketentuan 2
│   └── 2026_01_01_000002_create_media_user_table.php  ← Ketentuan 2 (FK + pivot)
├── routes/api.php                         ← Seluruh endpoint (route:list)
├── postman/FlipPlay.postman_collection.json ← Ketentuan 6
└── README.md                              ← Ketentuan 6 (panduan & hasil pengujian)
```
