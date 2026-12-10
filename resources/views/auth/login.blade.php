<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk &middot; Sinar Mart</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='24' fill='%23552ec9'/%3E%3Ctext x='50' y='66' font-size='46' font-family='Segoe UI,sans-serif' font-weight='bold' fill='%23fddd32' text-anchor='middle'%3ESM%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet" href="{{ asset('css/sinar.css') }}">
</head>
<body>
<div class="login-page">
    <div class="login-stack">
        <section class="login-card">
            <div class="login-brand">
                <div class="brand-mark">SM</div>
                <div>
                    <strong>Sinar Mart</strong>
                    <span>Sistem Informasi Toko</span>
                </div>
            </div>

            <div class="eyebrow">Selamat datang kembali</div>
            <h2>Masuk ke akun Anda</h2>
            <p>Gunakan username dan password yang diberikan oleh pemilik toko.</p>

            @if (session('sukses'))
                <div class="alert alert-sukses">
                    <x-icon name="check-circle" size="17"/>
                    <div>{{ session('sukses') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-gagal">
                    <x-icon name="alert" size="17"/>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.proses') }}" autocomplete="on">
                @csrf

                <div class="login-field field">
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" class="input @error('username') is-error @enderror"
                           value="{{ old('username') }}" placeholder="contoh: pemilik" required autofocus autocomplete="username">
                </div>

                <div class="login-field field">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input id="password" name="password" type="password" class="input @error('password') is-error @enderror"
                               placeholder="Masukkan password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Tampilkan password">
                            <x-icon name="eye" size="17"/>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:8px;">
                    <x-icon name="lock" size="16"/> Masuk
                </button>
            </form>

            <div class="demo-accounts">
                <h4>Akun demo</h4>
                <div class="demo-grid">
                    <button type="button" class="demo-btn" data-user="pemilik" data-pass="pemilik123">
                        <strong>Pemilik</strong>
                        <span>pemilik / pemilik123</span>
                    </button>
                    <button type="button" class="demo-btn" data-user="gudang" data-pass="gudang123">
                        <strong>Admin Gudang</strong>
                        <span>gudang / gudang123</span>
                    </button>
                    <button type="button" class="demo-btn" data-user="rina" data-pass="kasir123">
                        <strong>Kasir</strong>
                        <span>rina / kasir123</span>
                    </button>
                    <button type="button" class="demo-btn" data-user="pemasok" data-pass="pemasok123">
                        <strong>Pemasok</strong>
                        <span>pemasok / pemasok123</span>
                    </button>
                </div>
                <p style="font-size:11px; margin:10px 0 0; color:var(--tinta-50);">
                    Klik salah satu kartu untuk mengisi formulir secara otomatis.
                </p>
            </div>
        </section>

        <p class="login-footer">
            &copy; {{ date('Y') }} Toko Sinar Mart &middot; Proyek SAS Pemrograman Web 2
        </p>
    </div>
</div>

<script>
    document.querySelectorAll('.demo-btn').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            document.getElementById('username').value = tombol.dataset.user;
            document.getElementById('password').value = tombol.dataset.pass;
        });
    });

    document.querySelectorAll('[data-toggle-password]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var input = document.getElementById(tombol.dataset.togglePassword);
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });
</script>
</body>
</html>
