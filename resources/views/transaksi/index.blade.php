@extends('layouts.app')

@section('judul', 'Transaksi')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Penjualan</div>
        <h1>Riwayat Transaksi</h1>
        <p>Semua transaksi yang tercatat dapat diaudit. Transaksi lunas tidak boleh diubah atau dihapus.</p>
    </div>
    <div class="page-actions">
        @if (auth()->user()->peran === 'pemilik')
            <a href="{{ route('retur.create') }}" class="btn btn-light"><x-icon name="rotate" size="15"/> Ajukan Retur</a>
        @endif
        <a href="{{ route('shift.index') }}" class="btn btn-light"><x-icon name="wallet" size="15"/> Shift Kasir</a>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="receipt"/></div></div>
        <div class="stat-label">Total Transaksi Lunas</div>
        <div class="stat-value">{{ angka($ringkasan['jumlah']) }}</div>
        <div class="stat-note">Sepanjang riwayat</div>
    </div>
    <div class="stat biru">
        <div class="stat-top"><div class="stat-icon"><x-icon name="money"/></div></div>
        <div class="stat-label">Total Omzet</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['omzet']) }}</div>
        <div class="stat-note">Transaksi lunas</div>
    </div>
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="alert"/></div></div>
        <div class="stat-label">Diduga Duplikat</div>
        <div class="stat-value">{{ angka($ringkasan['duplikat']) }}</div>
        <div class="stat-note">Perlu ditinjau pemilik</div>
    </div>
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="cart"/></div></div>
        <div class="stat-label">Omzet Hari Ini</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['hari_ini']) }}</div>
        <div class="stat-note">{{ tanggal_id(today()) }}</div>
    </div>
</div>

@if ($kandidatDuplikat->isNotEmpty())
    <div class="alert alert-amber">
        <x-icon name="alert" size="17"/>
        <div>
            <strong>Terdeteksi {{ $kandidatDuplikat->count() }} pasangan transaksi mencurigakan.</strong>
            Pasangan dengan shift sama, total sama, dan selisih waktu &le; 5 menit. Buka detail transaksi untuk menandai duplikat beserta alasannya.
        </div>
    </div>
@endif

<div class="card">
    <form method="GET" action="{{ route('transaksi.index') }}" class="filter-bar">
        <div class="field grow">
            <label for="q">Cari nomor transaksi</label>
            <input id="q" name="q" type="search" class="input" value="{{ request('q') }}" placeholder="TRX-...">
        </div>
        <div class="field">
            <label for="dari">Dari tanggal</label>
            <input id="dari" name="dari" type="date" class="input" value="{{ request('dari') }}">
        </div>
        <div class="field">
            <label for="sampai">Sampai tanggal</label>
            <input id="sampai" name="sampai" type="date" class="input" value="{{ request('sampai') }}">
        </div>
        <div class="field">
            <label for="metode">Metode</label>
            <select id="metode" name="metode" class="select">
                <option value="">Semua metode</option>
                <option value="tunai" @selected(request('metode') === 'tunai')>Tunai</option>
                <option value="qris" @selected(request('metode') === 'qris')>QRIS</option>
                <option value="transfer" @selected(request('metode') === 'transfer')>Transfer</option>
            </select>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status" class="select">
                <option value="">Semua status</option>
                <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                <option value="diduga_duplikat" @selected(request('status') === 'diduga_duplikat')>Diduga duplikat</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="filter" size="15"/> Filter</button>
        <a href="{{ route('transaksi.index') }}" class="btn btn-light">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Waktu</th>
                    <th>Kasir / Shift</th>
                    <th>Metode</th>
                    <th class="num">Item</th>
                    <th class="num">Total</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $trx)
                    <tr>
                        <td><a href="{{ route('transaksi.show', $trx) }}" class="cell-title">{{ $trx->no_transaksi }}</a></td>
                        <td>{{ tanggal_id($trx->waktu, true) }}</td>
                        <td>
                            {{ $trx->shift->kasir->nama ?? '-' }}
                            <div class="cell-sub">Shift #{{ $trx->shift_id }}</div>
                        </td>
                        <td><span class="chip">{{ strtoupper($trx->metode) }}</span></td>
                        <td class="num">{{ angka($trx->detail_count) }}</td>
                        <td class="num strong">{{ rupiah($trx->total) }}</td>
                        <td>
                            <span class="badge {{ badge_status_transaksi($trx->status) }}">
                                {{ $trx->status === 'diduga_duplikat' ? 'Diduga Duplikat' : ucfirst($trx->status) }}
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('transaksi.show', $trx) }}" class="btn btn-light btn-sm"><x-icon name="eye" size="14"/> Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty">
                                <x-icon name="receipt" size="30"/>
                                <strong>Tidak ada transaksi</strong>
                                Sesuaikan filter atau rentang tanggal.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $transaksi->links('partials.pagination') }}
</div>
@endsection
