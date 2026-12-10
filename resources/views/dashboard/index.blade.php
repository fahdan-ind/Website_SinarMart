@extends('layouts.app')

@section('judul', 'Dashboard')

@section('content')
@php
    $peran = $user->peran;
    $maksGrafik = max(1, (float) $grafik->max('total'));
    $sapaan = now()->hour < 11 ? 'Selamat pagi' : (now()->hour < 15 ? 'Selamat siang' : (now()->hour < 19 ? 'Selamat sore' : 'Selamat malam'));
    $tugas = ($ringkasan['penerimaan_menunggu'] ?? 0) + ($ringkasan['retur_menunggu'] ?? 0) + ($ringkasan['transaksi_duplikat'] ?? 0);
@endphp

<div class="hero">
    <div class="eyebrow" style="color:#fddd32;">{{ $sapaan }}, {{ $user->nama }}</div>
    <h1>Ringkasan Toko Sinar Mart hari ini</h1>
    <p>
        @if ($peran === 'pemilik')
            Pantau penjualan, laba, stok menipis, serta keputusan yang menunggu persetujuan Anda.
        @elseif ($peran === 'admin_gudang')
            Kelola data barang, stok, penerimaan, dan pesanan restok agar rak toko selalu siap.
        @else
            Buka shift, catat transaksi pelanggan, dan tutup kas dengan rekap yang terkunci.
        @endif
    </p>

    <div class="hero-meta">
        <div>
            <span>Penjualan hari ini</span>
            <strong>{{ rupiah($ringkasan['penjualan']) }}</strong>
        </div>
        <div>
            <span>Transaksi lunas</span>
            <strong>{{ angka($ringkasan['jumlah_transaksi']) }} transaksi</strong>
        </div>
        <div>
            <span>Laba kotor</span>
            <strong>{{ rupiah($ringkasan['laba_kotor']) }}</strong>
        </div>
        <div>
            <span>Barang aktif</span>
            <strong>{{ angka($ringkasan['total_barang_aktif']) }} jenis</strong>
        </div>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat">
        <div class="stat-top">
            <div class="stat-icon"><x-icon name="cart"/></div>
            <span class="badge badge-hijau">Hari ini</span>
        </div>
        <div class="stat-label">Omzet Penjualan</div>
        <div class="stat-value">{{ rupiah($ringkasan['penjualan']) }}</div>
        <div class="stat-note">{{ angka($ringkasan['jumlah_transaksi']) }} transaksi berstatus lunas</div>
    </div>

    <div class="stat biru">
        <div class="stat-top">
            <div class="stat-icon"><x-icon name="trending"/></div>
            <span class="badge badge-biru">Laba</span>
        </div>
        <div class="stat-label">Laba Kotor</div>
        <div class="stat-value">{{ rupiah($ringkasan['laba_kotor']) }}</div>
        <div class="stat-note">Selisih harga jual dan harga beli</div>
    </div>

    <div class="stat amber">
        <div class="stat-top">
            <div class="stat-icon"><x-icon name="layers"/></div>
            <span class="badge badge-amber">Perhatian</span>
        </div>
        <div class="stat-label">Stok Menipis</div>
        <div class="stat-value">{{ angka($ringkasan['stok_menipis']->count()) }}</div>
        <div class="stat-note">Barang aktif dengan stok &le; minimum</div>
    </div>

    <div class="stat ungu">
        <div class="stat-top">
            <div class="stat-icon"><x-icon name="money"/></div>
            <span class="badge badge-ungu">Inventaris</span>
        </div>
        <div class="stat-label">Nilai Stok (harga beli)</div>
        <div class="stat-value">{{ rupiah($ringkasan['nilai_stok']) }}</div>
        <div class="stat-note">Akumulasi stok aktif &times; harga beli</div>
    </div>
</div>

<div class="grid grid-2-1 mb-3">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Tren Penjualan 7 Hari</h2>
                <p class="card-sub">Total omzet transaksi lunas per hari</p>
            </div>
            <span class="badge badge-hijau">Omzet</span>
        </div>
        <div class="card-body">
            <div class="chart">
                @foreach ($grafik as $titik)
                    @php $tinggi = max(4, (int) round(($titik->total / $maksGrafik) * 150)); @endphp
                    <div class="chart-col" title="{{ tanggal_id($titik->tanggal) }}: {{ rupiah($titik->total) }}">
                        <div class="chart-bar-wrap">
                            <div class="chart-bar" style="height: {{ $tinggi }}px;">
                                <span>{{ $titik->total > 0 ? angka($titik->total / 1000) . 'rb' : '' }}</span>
                            </div>
                        </div>
                        <div class="chart-label">{{ $titik->tanggal->locale('id')->translatedFormat('d M') }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Perlu Tindakan</h2>
                <p class="card-sub">Pekerjaan yang menunggu keputusan</p>
            </div>
            @if ($tugas > 0)
                <span class="badge badge-amber">{{ $tugas }} tugas</span>
            @endif
        </div>
        <div class="card-body">
            <div class="summary-row">
                <span class="label"><x-icon name="truck" size="14"/> Penerimaan menunggu verifikasi</span>
                <strong>{{ angka($ringkasan['penerimaan_menunggu']) }}</strong>
            </div>
            <div class="summary-row">
                <span class="label"><x-icon name="rotate" size="14"/> Retur menunggu persetujuan</span>
                <strong>{{ angka($ringkasan['retur_menunggu']) }}</strong>
            </div>
            <div class="summary-row">
                <span class="label"><x-icon name="alert" size="14"/> Transaksi diduga duplikat</span>
                <strong>{{ angka($ringkasan['transaksi_duplikat']) }}</strong>
            </div>
            <div class="summary-row">
                <span class="label"><x-icon name="layers" size="14"/> Barang stok menipis</span>
                <strong>{{ angka($ringkasan['stok_menipis']->count()) }}</strong>
            </div>

            <div class="divider"></div>

            <div class="flex flex-wrap gap-1">
                @if ($peran === 'pemilik')
                    <a href="{{ route('penerimaan.index', ['status' => 'menunggu']) }}" class="btn btn-primary btn-sm">Verifikasi penerimaan</a>
                    <a href="{{ route('retur.index', ['status' => 'menunggu']) }}" class="btn btn-light btn-sm">Tinjau retur</a>
                @elseif ($peran === 'admin_gudang')
                    <a href="{{ route('penerimaan.create') }}" class="btn btn-primary btn-sm">Catat penerimaan</a>
                    <a href="{{ route('pesanan.create') }}" class="btn btn-light btn-sm">Buat pesanan</a>
                @else
                    @if ($shiftAktif)
                        <a href="{{ route('kasir.pos') }}" class="btn btn-primary btn-sm">Transaksi Baru</a>
                        <a href="{{ route('shift.show', $shiftAktif) }}" class="btn btn-light btn-sm">Rekap shift aktif</a>
                    @else
                        <a href="{{ route('shift.buka') }}" class="btn btn-primary btn-sm">Buka shift</a>
                    @endif
                    <a href="{{ route('transaksi.index') }}" class="btn btn-light btn-sm">Lihat transaksi</a>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($peran === 'kasir')
    <div class="card mb-3">
        <div class="card-head">
            <div>
                <h2 class="card-title">Status Shift Anda</h2>
                <p class="card-sub">Satu kasir hanya boleh memiliki satu shift terbuka</p>
            </div>
            <span class="badge {{ $shiftAktif ? 'badge-hijau' : 'badge-abu' }}">{{ $shiftAktif ? 'Shift terbuka' : 'Tidak ada shift' }}</span>
        </div>
        <div class="card-body">
            @if ($shiftAktif)
                <div class="grid grid-3">
                    <div>
                        <div class="stat-label">Waktu buka</div>
                        <strong>{{ tanggal_id($shiftAktif->waktu_buka, true) }}</strong>
                    </div>
                    <div>
                        <div class="stat-label">Modal awal</div>
                        <strong>{{ rupiah($shiftAktif->modal_awal) }}</strong>
                    </div>
                    <div>
                        <div class="stat-label">Uang seharusnya di laci</div>
                        <strong>{{ rupiah($shiftAktif->uangSeharusnya()) }}</strong>
                    </div>
                </div>
            @else
                <div class="flex-between flex-wrap">
                    <p class="muted mb-0">Anda belum membuka shift. Buka shift terlebih dahulu sebelum melayani transaksi.</p>
                    <a href="{{ route('shift.buka') }}" class="btn btn-primary btn-sm">Buka shift sekarang</a>
                </div>
            @endif
        </div>
    </div>
@endif

<div class="grid grid-2 mb-3">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Transaksi Terbaru</h2>
                <p class="card-sub">Enam transaksi terakhir di semua shift</p>
            </div>
            <a href="{{ route('transaksi.index') }}" class="btn btn-ghost btn-sm">Lihat semua <x-icon name="arrow-right" size="14"/></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Waktu</th>
                        <th class="num">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transaksiTerbaru as $trx)
                        <tr>
                            <td>
                                <a href="{{ route('transaksi.show', $trx) }}" class="cell-title">{{ $trx->no_transaksi }}</a>
                                <div class="cell-sub">{{ $trx->shift->kasir->nama ?? 'Tanpa kasir' }} &middot; {{ strtoupper($trx->metode) }}</div>
                            </td>
                            <td>{{ tanggal_id($trx->waktu, true) }}</td>
                            <td class="num strong">{{ rupiah($trx->total) }}</td>
                            <td>
                                <span class="badge {{ badge_status_transaksi($trx->status) }}">
                                    {{ $trx->status === 'diduga_duplikat' ? 'Diduga Duplikat' : ucfirst($trx->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty">Belum ada transaksi.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Stok Kritis</h2>
                <p class="card-sub">Segera lakukan restok agar penjualan tidak terhenti</p>
            </div>
            <a href="{{ route('stok.index', ['status' => 'menipis']) }}" class="btn btn-ghost btn-sm">Semua <x-icon name="arrow-right" size="14"/></a>
        </div>
        <div class="card-body">
            @forelse ($stokKritis as $item)
                @php
                    $rasio = $item->stok_minimum > 0 ? min(100, round(($item->stok / max(1, $item->stok_minimum)) * 100)) : 0;
                @endphp
                <div style="margin-bottom:13px;">
                    <div class="flex-between" style="margin-bottom:5px;">
                        <div>
                            <span class="cell-title">{{ $item->nama }}</span>
                            <span class="cell-sub"> &middot; {{ $item->kode }}</span>
                        </div>
                        <span class="badge {{ $item->stok == 0 ? 'badge-merah' : 'badge-amber' }}">
                            {{ $item->stok }} / min {{ $item->stok_minimum }}
                        </span>
                    </div>
                    <div class="progress {{ $item->stok == 0 ? 'merah' : 'amber' }}"><span style="width: {{ max(3, $rasio) }}%"></span></div>
                </div>
            @empty
                <div class="empty">
                    <x-icon name="check-circle" size="30"/>
                    <strong>Semua stok aman</strong>
                    Tidak ada barang yang berada di bawah batas minimum.
                </div>
            @endforelse
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Penerimaan Barang Terbaru</h2>
                <p class="card-sub">Status verifikasi pemilik atas faktur yang dicatat gudang</p>
            </div>
            <a href="{{ route('penerimaan.index') }}" class="btn btn-ghost btn-sm">Semua <x-icon name="arrow-right" size="14"/></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Faktur</th><th>Pemasok</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($penerimaanTerbaru as $terima)
                        <tr>
                            <td>
                                <a href="{{ route('penerimaan.show', $terima) }}" class="cell-title">{{ $terima->no_faktur }}</a>
                                <div class="cell-sub">{{ tanggal_id($terima->tanggal) }}</div>
                            </td>
                            <td>{{ $terima->pemasok->nama ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $terima->status_verifikasi === 'disetujui' ? 'badge-hijau' : ($terima->status_verifikasi === 'ditolak' ? 'badge-merah' : 'badge-amber') }}">
                                    {{ $terima->labelVerifikasi() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty">Belum ada penerimaan.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Pesanan Restok Aktif</h2>
                <p class="card-sub">Pesanan yang belum selesai diterima</p>
            </div>
            <a href="{{ route('pesanan.index') }}" class="btn btn-ghost btn-sm">Semua <x-icon name="arrow-right" size="14"/></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No. Pesanan</th><th>Pemasok</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($pesananAktif as $po)
                        <tr>
                            <td>
                                <a href="{{ route('pesanan.show', $po) }}" class="cell-title">{{ $po->no_pesanan }}</a>
                                <div class="cell-sub">{{ tanggal_id($po->tanggal) }} &middot; {{ $po->detail->count() }} item</div>
                            </td>
                            <td>{{ $po->pemasok->nama ?? '-' }}</td>
                            <td><span class="badge badge-biru">{{ $po->labelStatus() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty">Tidak ada pesanan aktif.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
