<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard') &middot; Sinar Mart</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='24' fill='%23552ec9'/%3E%3Ctext x='50' y='66' font-size='46' font-family='Segoe UI,sans-serif' font-weight='bold' fill='%23fddd32' text-anchor='middle'%3ESM%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet" href="{{ asset('css/sinar.css') }}">
</head>
<body class="app-shell">
@php
    $u = auth()->user();
    $nav = app(\App\Services\NavService::class)->untuk($u);
    $aktif = function (...$pola) {
        return request()->routeIs(...$pola) ? 'active' : '';
    };
    $peran = $u->peran;
@endphp

<div class="sidebar-overlay" onclick="document.body.classList.remove('sidebar-open')"></div>

<aside class="sidebar">
    <div class="brand">
        <div class="brand-mark">SM</div>
        <div class="brand-text">
            <strong>Sinar Mart</strong>
            <span> Sistem Toko</span>
        </div>
    </div>

    <div class="sidebar-scroll">
        @if ($u->isPemasok())
            <div class="nav-group">
                <div class="nav-label">Portal Pemasok</div>
                <a class="nav-link {{ $aktif('pemasok.dashboard') }}" href="{{ route('pemasok.dashboard') }}">
                    <x-icon name="grid"/> Dashboard
                </a>
                <a class="nav-link {{ $aktif('pemasok.pesanan*') }}" href="{{ route('pemasok.pesanan') }}">
                    <x-icon name="clipboard"/> Pesanan Masuk
                    @if (($nav['pesanan_masuk'] ?? 0) > 0)
                        <span class="nav-badge">{{ $nav['pesanan_masuk'] }}</span>
                    @endif
                </a>
                <a class="nav-link {{ $aktif('pemasok.penerimaan*') }}" href="{{ route('pemasok.penerimaan') }}">
                    <x-icon name="truck"/> Penerimaan Barang
                </a>
                <a class="nav-link {{ $aktif('pemasok.pembayaran') }}" href="{{ route('pemasok.pembayaran') }}">
                    <x-icon name="wallet"/> Status Pembayaran
                </a>
            </div>
        @else
            <div class="nav-group">
                <div class="nav-label">Utama</div>
                <a class="nav-link {{ $aktif('dashboard') }}" href="{{ route('dashboard') }}">
                    <x-icon name="grid"/> Dashboard
                </a>
            </div>

            @if (in_array($peran, ['pemilik', 'admin_gudang'], true))
                <div class="nav-group">
                    <div class="nav-label">Gudang &amp; Pengadaan</div>
                    <a class="nav-link {{ $aktif('barang.*') }}" href="{{ route('barang.index') }}">
                        <x-icon name="box"/> Data Barang
                    </a>
                    <a class="nav-link {{ $aktif('stok.*') }}" href="{{ route('stok.index') }}">
                        <x-icon name="layers"/> Stok &amp; Low Stock
                        @if (($nav['stok'] ?? 0) > 0)
                            <span class="nav-badge">{{ $nav['stok'] }}</span>
                        @endif
                    </a>
                    <a class="nav-link {{ $aktif('penerimaan.*') }}" href="{{ route('penerimaan.index') }}">
                        <x-icon name="truck"/> Penerimaan Barang
                        @if (($nav['penerimaan'] ?? 0) > 0)
                            <span class="nav-badge">{{ $nav['penerimaan'] }}</span>
                        @endif
                    </a>
                    <a class="nav-link {{ $aktif('pesanan.*') }}" href="{{ route('pesanan.index') }}">
                        <x-icon name="clipboard"/> Pesanan Restok
                    </a>
                </div>
            @endif

            @if (in_array($peran, ['pemilik', 'kasir'], true))
                <div class="nav-group">
                    <div class="nav-label">Penjualan &amp; Kasir</div>
                    @if ($peran === 'kasir')
                        <a class="nav-link {{ $aktif('kasir.*') }}" href="{{ route('kasir.pos') }}">
                            <x-icon name="cart"/> Transaksi Baru
                        </a>
                    @endif
                    <a class="nav-link {{ $aktif('transaksi.*') }}" href="{{ route('transaksi.index') }}">
                        <x-icon name="receipt"/> Transaksi
                    </a>
                    <a class="nav-link {{ $aktif('retur.*') }}" href="{{ route('retur.index') }}">
                        <x-icon name="rotate"/> Retur Barang
                        @if (($nav['retur'] ?? 0) > 0)
                            <span class="nav-badge">{{ $nav['retur'] }}</span>
                        @endif
                    </a>
                    <a class="nav-link {{ $aktif('shift.*') }}" href="{{ route('shift.index') }}">
                        <x-icon name="wallet"/> Shift Kasir
                    </a>
                </div>
            @endif

            @if (in_array($peran, ['pemilik', 'admin_gudang'], true))
                <div class="nav-group">
                    <div class="nav-label">Keuangan</div>
                    <a class="nav-link {{ $aktif('pembayaran.*') }}" href="{{ route('pembayaran.index') }}">
                        <x-icon name="money"/> Pembayaran Pemasok
                    </a>
                </div>
            @endif

            @if ($peran === 'pemilik')
                <div class="nav-group">
                    <div class="nav-label">Pemilik</div>
                    <a class="nav-link {{ $aktif('laporan.*') }}" href="{{ route('laporan.index') }}">
                        <x-icon name="chart"/> Laporan Penjualan
                    </a>
                    <a class="nav-link {{ $aktif('jejak.*') }}" href="{{ route('jejak.index') }}">
                        <x-icon name="history"/> Jejak Perubahan
                    </a>
                </div>
            @endif

            @if ($peran === 'admin_gudang')
                <div class="nav-group">
                    <div class="nav-label">Laporan</div>
                    <a class="nav-link {{ $aktif('transaksi.*') }}" href="{{ route('transaksi.index') }}">
                        <x-icon name="receipt"/> Riwayat Transaksi
                    </a>
                </div>
            @endif
        @endif
    </div>

    <div class="sidebar-footer">
        <div><strong>Peran:</strong> {{ $u->labelPeran() }}</div>
        <div>SMK Bina Informatika &middot; 2026/2027</div>
    </div>
</aside>

<div class="main">
    <header class="topbar">
        <button type="button" class="menu-btn" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Buka menu">
            <x-icon name="menu" size="20"/>
        </button>
        <div class="topbar-date">
            <x-icon name="calendar" size="15"/>
            {{ now()->locale('id')->translatedFormat('l, d F Y') }}
        </div>
        <div class="topbar-spacer"></div>
        <div class="user-chip">
            <div class="avatar">{{ inisial($u->nama) }}</div>
            <div>
                <strong>{{ $u->nama }}</strong>
                <span>{{ $u->labelPeran() }}</span>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout-btn" title="Keluar dari aplikasi">
                <x-icon name="logout" size="17"/>
            </button>
        </form>
    </header>

    <main class="content">
        @if (session('sukses'))
            <div class="alert alert-sukses">
                <x-icon name="check-circle" size="17"/>
                <div>{{ session('sukses') }}</div>
            </div>
        @endif

        @if (session('gagal'))
            <div class="alert alert-gagal">
                <x-icon name="alert" size="17"/>
                <div>{{ session('gagal') }}</div>
            </div>
        @endif

        @if (session('info'))
            <div class="alert alert-info">
                <x-icon name="info" size="17"/>
                <div>{{ session('info') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-gagal">
                <x-icon name="alert" size="17"/>
                <div>
                    <strong>Periksa kembali isian berikut:</strong>
                    <ul style="margin:6px 0 0; padding-left:18px;">
                        @foreach ($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script>
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.body.classList.remove('sidebar-open');
        }
    });

    document.querySelectorAll('[data-toggle-password]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var input = document.getElementById(tombol.dataset.togglePassword);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            tombol.classList.toggle('is-open');
        });
    });

    document.querySelectorAll('[data-konfirmasi]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!confirm(form.dataset.konfirmasi)) {
                e.preventDefault();
            }
        });
    });
</script>
@stack('scripts')
</body>
</html>
