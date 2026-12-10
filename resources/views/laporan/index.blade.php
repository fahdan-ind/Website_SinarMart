@extends('layouts.app')

@section('judul', 'Laporan Penjualan')

@section('content')
@php $maksGrafik = max(1, (float) $grafik->max('total')); @endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Pemilik</div>
        <h1>Laporan Penjualan</h1>
        <p>Analisis omzet, laba kotor, metode pembayaran, dan barang terlaris per periode.</p>
    </div>
    <div class="page-actions no-print">
        <button type="button" class="btn btn-light" onclick="window.print()"><x-icon name="printer" size="15"/> Cetak</button>
    </div>
</div>

<div class="card mb-3 no-print">
    <form method="GET" action="{{ route('laporan.index') }}" class="filter-bar">
        <div class="field">
            <label for="periode">Periode</label>
            <select id="periode" name="periode" class="select">
                <option value="harian" @selected($periode === 'harian')>Harian</option>
                <option value="mingguan" @selected($periode === 'mingguan')>Mingguan</option>
                <option value="bulanan" @selected($periode === 'bulanan')>Bulanan</option>
            </select>
        </div>
        <div class="field">
            <label for="tanggal">Tanggal acuan</label>
            <input id="tanggal" name="tanggal" type="date" class="input" value="{{ $tanggal->toDateString() }}">
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="chart" size="15"/> Tampilkan</button>
    </form>
</div>

<div class="hero mb-3" style="padding:22px 26px;">
    <div class="eyebrow" style="color:#fddd32;">Periode laporan</div>
    <h1 style="font-size:23px;">{{ $judul }}</h1>
    <div class="hero-meta">
        <div><span>Omzet</span><strong>{{ rupiah($totalOmzet) }}</strong></div>
        <div><span>Transaksi</span><strong>{{ angka($totalTransaksi) }}</strong></div>
        <div><span>Laba kotor</span><strong>{{ rupiah($labaKotor) }}</strong></div>
        <div><span>Rata-rata / transaksi</span><strong>{{ rupiah($totalTransaksi > 0 ? $totalOmzet / $totalTransaksi : 0) }}</strong></div>
    </div>
</div>

<div class="grid grid-2-1 mb-3">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Omzet 7 Hari Terakhir</h2>
                <p class="card-sub">Gambaran singkat performa penjualan terbaru</p>
            </div>
        </div>
        <div class="card-body">
            <div class="chart">
                @foreach ($grafik as $titik)
                    @php $tinggi = max(4, (int) round(($titik->total / $maksGrafik) * 150)); @endphp
                    <div class="chart-col" title="{{ tanggal_id($titik->tanggal) }}: {{ rupiah($titik->total) }}">
                        <div class="chart-bar-wrap">
                            <div class="chart-bar" style="height: {{ $tinggi }}px;">
                                <span>{{ $titik->total > 0 ? angka($titik->total / 1000).'rb' : '' }}</span>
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
                <h2 class="card-title">Metode Pembayaran</h2>
                <p class="card-sub">Kontribusi tiap metode pada periode ini</p>
            </div>
        </div>
        <div class="card-body">
            @forelse ($rekapMetode as $metode)
                @php $persen = $totalOmzet > 0 ? round(($metode->total / $totalOmzet) * 100, 1) : 0; @endphp
                <div style="margin-bottom:13px;">
                    <div class="flex-between" style="margin-bottom:5px;">
                        <span class="cell-title">{{ ucfirst($metode->metode) }}</span>
                        <span class="cell-sub">{{ rupiah($metode->total) }} &middot; {{ $persen }}%</span>
                    </div>
                    <div class="progress"><span style="width: {{ max(2, $persen) }}%"></span></div>
                    <div class="cell-sub" style="margin-top:3px;">{{ angka($metode->jumlah) }} transaksi</div>
                </div>
            @empty
                <div class="empty">Belum ada transaksi pada periode ini.</div>
            @endforelse
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-head">
        <div>
            <h2 class="card-title">Barang Terlaris</h2>
            <p class="card-sub">Sepuluh barang dengan penjualan terbanyak</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>#</th><th>Barang</th><th class="num">Terjual</th><th class="num">Omzet</th><th class="num">Laba</th></tr></thead>
            <tbody>
                @forelse ($terlaris as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <span class="cell-title">{{ $item->nama }}</span>
                            <div class="cell-sub">{{ $item->kode_barang }}</div>
                        </td>
                        <td class="num">{{ angka($item->jumlah_terjual) }}</td>
                        <td class="num">{{ rupiah($item->omzet) }}</td>
                        <td class="num" style="color:var(--hijau-600);">{{ rupiah($item->laba) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty">Belum ada penjualan pada periode ini.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Rekap {{ ucfirst($periode) }}</h2>
                <p class="card-sub">Data dari view laporan database</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ $periode === 'bulanan' ? 'Bulan' : ($periode === 'mingguan' ? 'Minggu' : 'Tanggal') }}</th>
                        <th class="num">Transaksi</th>
                        <th class="num">Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekap as $baris)
                        <tr>
                            <td>
                                {{ $baris->bulan ?? $baris->tahun_minggu ?? $baris->tanggal ?? '-' }}
                            </td>
                            <td class="num">{{ angka($baris->jumlah_transaksi ?? $baris->jumlah ?? 0) }}</td>
                            <td class="num strong">{{ rupiah($baris->total_penjualan ?? $baris->total ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty">Tidak ada data rekap.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Stok Menipis</h2>
                <p class="card-sub">Barang yang perlu segera direstok</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Barang</th><th class="num">Stok</th><th class="num">Minimum</th></tr></thead>
                <tbody>
                    @forelse ($stokMenipis as $item)
                        <tr>
                            <td>
                                <span class="cell-title">{{ $item->nama }}</span>
                                <div class="cell-sub">{{ $item->kode }}</div>
                            </td>
                            <td class="num"><span class="badge {{ $item->stok == 0 ? 'badge-merah' : 'badge-amber' }}">{{ angka($item->stok) }}</span></td>
                            <td class="num">{{ angka($item->stok_minimum) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty">Semua stok aman.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
