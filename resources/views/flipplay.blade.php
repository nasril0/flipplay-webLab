<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="api-base-url" content="{{ rtrim(config('app.url'), '/') }}/api">
    <title>FlipPlay — Frontend Integrasi API</title>
    <link rel="stylesheet" href="{{ asset('css/flipplay.css') }}">
    <script src="{{ asset('js/flipplay.js') }}" defer></script>
</head>
<body>
    <header class="topbar">
        <div class="wrap topbar-inner">
            <a class="brand" href="#/">FlipPlay</a>
            <nav class="nav">
                <a href="#/" data-nav="catalog">Katalog</a>
                <a href="#/recently-viewed" data-nav="history" id="nav-history" hidden>Riwayat</a>
                <a href="#/creator" data-nav="creator" id="nav-creator" hidden>Creator Studio</a>
            </nav>
            <div class="auth-nav">
                <span id="user-info" hidden></span>
                <a class="btn btn-ghost" href="#/login" id="nav-login">Login</a>
                <a class="btn btn-ghost" href="#/register" id="nav-register">Daftar</a>
                <button class="btn btn-ghost" type="button" id="btn-logout" hidden>Logout</button>
            </div>
        </div>
    </header>

    <main class="wrap">
        <div id="notice" class="notice" hidden></div>

        <section id="view-auth" hidden>
            <div class="auth-grid">
                <div class="card" id="card-login">
                    <h1>Login</h1>
                    <p class="muted">Masuk untuk mengelola koleksi dan konten.</p>
                    <form id="login-form" novalidate>
                        <label>Email
                            <input type="email" name="email" autocomplete="email">
                            <small class="field-error" data-error-for="email"></small>
                        </label>
                        <label>Password
                            <input type="password" name="password" autocomplete="current-password">
                            <small class="field-error" data-error-for="password"></small>
                        </label>
                        <p class="form-error" id="login-error"></p>
                        <button class="btn btn-primary" type="submit" id="login-submit">Login</button>
                    </form>
                    <p class="muted">Belum punya akun? <a href="#/register">Daftar</a></p>
                </div>

                <div class="card" id="card-register" hidden>
                    <h1>Daftar</h1>
                    <p class="muted">Akun baru otomatis mendapat role <code>user</code>.</p>
                    <form id="register-form" novalidate>
                        <label>Nama
                            <input type="text" name="name" autocomplete="name">
                            <small class="field-error" data-error-for="name"></small>
                        </label>
                        <label>Email
                            <input type="email" name="email" autocomplete="email">
                            <small class="field-error" data-error-for="email"></small>
                        </label>
                        <label>Password
                            <input type="password" name="password" autocomplete="new-password">
                            <small class="field-error" data-error-for="password"></small>
                        </label>
                        <p class="form-error" id="register-error"></p>
                        <button class="btn btn-primary" type="submit" id="register-submit">Daftar</button>
                    </form>
                    <p class="muted">Sudah punya akun? <a href="#/login">Login</a></p>
                </div>
            </div>
        </section>

        <section id="view-catalog" hidden>
            <h1>Katalog FlipPlay</h1>
            <p class="status" id="catalog-status" hidden>Memuat konten...</p>
            <p class="form-error" id="catalog-error" hidden></p>
            <div class="grid" id="catalog-grid"></div>
        </section>

        <section id="view-detail" hidden>
            <p><a href="#/">← Kembali ke katalog</a></p>
            <p class="status" id="detail-status" hidden></p>
            <p class="form-error" id="detail-error" hidden></p>
            <article class="card detail-card" id="detail-content" hidden></article>
        </section>

        <section id="view-history" hidden>
            <h1>Riwayat Kunjungan</h1>
            <p class="muted">Media yang terakhir Anda kunjungi, diurutkan dari yang terbaru.</p>
            <p class="status" id="history-status" hidden></p>
            <p class="form-error" id="history-error" hidden></p>
            <div class="grid" id="history-list"></div>
        </section>

        <section id="view-creator" hidden>
            <h1>Creator Studio</h1>
            <p class="status" id="creator-status" hidden>Memuat konten...</p>
            <p class="form-error" id="creator-error" hidden></p>

            <div class="card">
                <h2 id="creator-form-title">Tambah Konten</h2>
                <form id="creator-form" novalidate>
                    <div class="form-grid">
                        <label>Judul
                            <input type="text" name="title">
                            <small class="field-error" data-error-for="title"></small>
                        </label>
                        <label>Jenis
                            <select name="type">
                                <option value="">-- pilih --</option>
                                <option value="anime">anime</option>
                                <option value="manga">manga</option>
                                <option value="drama">drama</option>
                                <option value="light_novel">light_novel</option>
                            </select>
                            <small class="field-error" data-error-for="type"></small>
                        </label>
                        <label>Genre
                            <input type="text" name="genre">
                            <small class="field-error" data-error-for="genre"></small>
                        </label>
                        <label>Tahun
                            <input type="number" name="year">
                            <small class="field-error" data-error-for="year"></small>
                        </label>
                        <label>Rating
                            <input type="number" name="rating" step="0.1">
                            <small class="field-error" data-error-for="rating"></small>
                        </label>
                        <label>Thumbnail (jpg/jpeg/png/webp, maks. 2 MB)
                            <input type="file" name="thumbnail" accept=".jpg,.jpeg,.png,.webp">
                            <small class="field-error" data-error-for="thumbnail"></small>
                        </label>
                    </div>
                    <div class="actions">
                        <button class="btn btn-primary" type="submit" id="creator-submit">Simpan Konten</button>
                        <button class="btn btn-ghost" type="button" id="creator-cancel" hidden>Batal Ubah</button>
                    </div>
                </form>
            </div>

            <h2>Daftar Konten</h2>
            <div class="grid" id="creator-list"></div>
        </section>
    </main>
</body>
</html>
