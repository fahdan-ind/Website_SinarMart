@extends('layouts.app')

@section('judul', 'Retur Barang')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Penjualan</div>
        <h1>Retur Barang</h1>
        <p>Ajukan pengembalian barang dari transaksi. Pemilik memutuskan apakah barang layak dijual kembali atau menjadi kerugian.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('retur.create') }}" class="btn btn-primary"><x-icon name="plus" size="15"/> Ajukan Retur</a>
    </div>
</div>

<div class="grid grid-3 mb-3">
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="clock"/></div></div>
        <div class="stat-label">Menunggu Persetujuan</div>
        <div class="stat-value">{{ angka($ringkasan['menunggu']) }}</div>
        <div class="stat-note">Belum mengubah stok</div>
    </div>
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="check-circle"/></div></div>
        <div class="stat-label">Disetujui</div>
        <div class="stat-value">{{ angka($ringkasan['disetujui']) }}</div>
        <div class="stat-note">Nilai layak jual {{ rupiah($ringkasan['nilai_layak']) }}</div>
    </div>
    <div class="stat merah">
        <div class="stat-top"><div class="stat-icon"><x-icon name="x"/></div></div>
        <div class="stat-label">Ditolak</div>
        <div class="stat-value">{{ angka($ringkasan['ditolak']) }}</div>
        <div class="stat-note">Stok tidak berubah</div>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('retur.index') }}" class="filter-bar">
        <div class="field grow">
            <label for="q">Cari retur / transaksi</label>
            <input id="q" name="q" type="search" class="input" value="{{ request('q') }}" placeholder="RTR-... atau TRX-...">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status" class="select">
                <option value="">Semua status</option>
                <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu</option>
                <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
                <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="filter" size="15"/> Filter</button>
        <a href="{{ route('retur.index') }}" class="btn btn-light">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Retur</th>
                    <th>Transaksi</th>
                    <th>Barang</th>
                    <th class="num">Qty</th>
                    <th>Tindakan</th>
                    <th>Layak Jual</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($retur as $r)
                    <tr>
                        <td>
                            <a href="{{ route('retur.show', $r) }}" class="cell-title">{{ $r->no_retur }}</a>
                            <div class="cell-sub">{{ tanggal_id($r->waktu, true) }}</div>
                        </td>
                        <td><a href="{{ route('transaksi.show', $r->transaksi_id) }}">{{ $r->transaksi->no_transaksi ?? '-' }}</a></td>
                        <td>
                            {{ $r->barang->nama ?? $r->kode_barang }}
                            <div class="cell-sub">{{ $r->kode_barang }}</div>
                        </td>
                        <td class="num">{{ angka($r->jumlah) }}</td>
                        <td><span class="chip">{{ $r->tindakan === 'uang_kembali' ? 'Uang kembali' : 'Tukar barang' }}</span></td>
                        <td><span class="badge {{ $r->layak_jual ? 'badge-hijau' : 'badge-amber' }}">{{ $r->layak_jual ? 'Ya' : 'Tidak' }}</span></td>
                        <td>
                            <span class="badge {{ $r->status === 'disetujui' ? 'badge-hijau' : ($r->status === 'ditolak' ? 'badge-merah' : 'badge-amber') }}">
                                {{ $r->labelStatus() }}
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('retur.show', $r) }}" class="btn btn-light btn-sm"><x-icon name="eye" size="14"/> Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty">
                                <x-icon name="rotate" size="30"/>
                                <strong>Belum ada retur</strong>
                                Retur dapat diajukan dari halaman detail transaksi.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $retur->links('partials.pagination') }}
</div>
@endsection
