@extends('layouts.app')

@section('judul', 'Stok & Low Stock')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Gudang</div>
        <h1>Stok &amp; Low Stock</h1>
        <p>Pantau ketersediaan barang, stok rusak, dan lakukan penyesuaian stok dengan alasan yang tercatat.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('pesanan.create') }}" class="btn btn-light"><x-icon name="clipboard" size="15"/> Buat pesanan restok</a>
        <a href="{{ route('penerimaan.create') }}" class="btn btn-primary"><x-icon name="truck" size="15"/> Catat penerimaan</a>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="box"/></div></div>
        <div class="stat-label">Jenis Barang Aktif</div>
        <div class="stat-value">{{ angka($ringkasan['jenis']) }}</div>
        <div class="stat-note">Barang yang masih dijual</div>
    </div>
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="alert"/></div></div>
        <div class="stat-label">Stok Menipis</div>
        <div class="stat-value">{{ angka($ringkasan['menipis']) }}</div>
        <div class="stat-note">Stok &le; batas minimum</div>
    </div>
    <div class="stat merah">
        <div class="stat-top"><div class="stat-icon"><x-icon name="slash"/></div></div>
        <div class="stat-label">Stok Habis</div>
        <div class="stat-value">{{ angka($ringkasan['habis']) }}</div>
        <div class="stat-note">Tidak dapat dijual saat ini</div>
    </div>
    <div class="stat ungu">
        <div class="stat-top"><div class="stat-icon"><x-icon name="money"/></div></div>
        <div class="stat-label">Nilai Stok</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['nilai']) }}</div>
        <div class="stat-note">{{ angka($ringkasan['rusak']) }} unit tercatat rusak</div>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('stok.index') }}" class="filter-bar">
        <div class="field grow">
            <label for="q">Cari barang</label>
            <input id="q" name="q" type="search" class="input" value="{{ request('q') }}" placeholder="Kode atau nama barang...">
        </div>
        <div class="field">
            <label for="status">Tampilkan</label>
            <select id="status" name="status" class="select">
                <option value="">Semua barang</option>
                <option value="menipis" @selected(request('status') === 'menipis')>Stok menipis</option>
                <option value="habis" @selected(request('status') === 'habis')>Stok habis</option>
                <option value="rusak" @selected(request('status') === 'rusak')>Ada stok rusak</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="filter" size="15"/> Terapkan</button>
        <a href="{{ route('stok.index') }}" class="btn btn-light">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="num">Stok</th>
                    <th class="num">Minimum</th>
                    <th class="num">Rusak</th>
                    <th>Kondisi</th>
                    <th class="text-right">Penyesuaian</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barang as $item)
                    @php
                        $rasio = $item->stok_minimum > 0 ? min(100, round(($item->stok / max(1, $item->stok_minimum)) * 100)) : ($item->stok > 0 ? 100 : 0);
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('barang.show', $item) }}" class="cell-title">{{ $item->nama }}</a>
                            <div class="cell-sub">{{ $item->kode }} &middot; {{ $item->kategori }} &middot; {{ $item->satuan }}</div>
                        </td>
                        <td class="num">
                            <strong style="font-size:15px;">{{ angka($item->stok) }}</strong>
                            <div class="progress {{ $item->stok == 0 ? 'merah' : ($item->stok <= $item->stok_minimum ? 'amber' : '') }}"
                                 style="width:80px; margin-left:auto; margin-top:5px;">
                                <span style="width: {{ max(3, $rasio) }}%"></span>
                            </div>
                        </td>
                        <td class="num">{{ angka($item->stok_minimum) }}</td>
                        <td class="num">
                            @if ($item->stok_rusak > 0)
                                <span class="badge badge-merah">{{ angka($item->stok_rusak) }}</span>
                            @else
                                <span class="muted">0</span>
                            @endif
                        </td>
                        <td>
                            @if ($item->stok == 0)
                                <span class="badge badge-merah">Habis</span>
                            @elseif ($item->stok <= $item->stok_minimum)
                                <span class="badge badge-amber">Menipis</span>
                            @else
                                <span class="badge badge-hijau">Aman</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <details>
                                <summary class="btn btn-light btn-sm" style="list-style:none; cursor:pointer;">Sesuaikan</summary>
                                <form method="POST" action="{{ route('stok.penyesuaian', $item) }}" style="margin-top:10px; min-width:220px;">
                                    @csrf
                                    <div class="field mb-1">
                                        <label>Stok baru (saat ini {{ $item->stok }})</label>
                                        <input name="stok_baru" type="number" min="0" step="1" class="input" value="{{ $item->stok }}" required>
                                    </div>
                                    <div class="field mb-1">
                                        <label>Alasan</label>
                                        <input name="alasan" type="text" class="input" maxlength="255" placeholder="Contoh: hasil stock opname" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm btn-block">Simpan</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <x-icon name="check-circle" size="30"/>
                                <strong>Tidak ada data</strong>
                                Tidak ada barang yang sesuai dengan filter.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $barang->links('partials.pagination') }}
</div>
@endsection
