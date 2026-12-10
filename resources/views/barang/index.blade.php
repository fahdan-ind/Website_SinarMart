@extends('layouts.app')

@section('judul', 'Data Barang')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Master Data</div>
        <h1>Data Barang &amp; Harga</h1>
        <p>Kelola katalog barang tanpa menghapus riwayat. Barang yang tidak dijual lagi cukup dinonaktifkan.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('barang.create') }}" class="btn btn-primary"><x-icon name="plus" size="15"/> Tambah Barang</a>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="box"/></div></div>
        <div class="stat-label">Total Barang</div>
        <div class="stat-value">{{ angka($ringkasan['total']) }}</div>
        <div class="stat-note">{{ angka($ringkasan['aktif']) }} aktif &middot; {{ angka($ringkasan['nonaktif']) }} nonaktif</div>
    </div>
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="alert"/></div></div>
        <div class="stat-label">Stok Menipis</div>
        <div class="stat-value">{{ angka($ringkasan['menipis']) }}</div>
        <div class="stat-note">Perlu segera direstok</div>
    </div>
    <div class="stat biru">
        <div class="stat-top"><div class="stat-icon"><x-icon name="money"/></div></div>
        <div class="stat-label">Nilai Stok</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['nilai_stok']) }}</div>
        <div class="stat-note">Stok aktif &times; harga beli</div>
    </div>
    <div class="stat ungu">
        <div class="stat-top"><div class="stat-icon"><x-icon name="tag"/></div></div>
        <div class="stat-label">Kategori</div>
        <div class="stat-value">{{ angka($kategori->count()) }}</div>
        <div class="stat-note">Kelompok barang terdaftar</div>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('barang.index') }}" class="filter-bar">
        <div class="field grow">
            <label for="q">Cari barang</label>
            <input id="q" name="q" type="search" class="input" value="{{ request('q') }}" placeholder="Kode, nama, atau kategori...">
        </div>
        <div class="field">
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori" class="select">
                <option value="">Semua kategori</option>
                @foreach ($kategori as $kat)
                    <option value="{{ $kat }}" @selected(request('kategori') === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status" class="select">
                <option value="">Semua status</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <div class="field">
            <label for="stok">Stok</label>
            <select id="stok" name="stok" class="select">
                <option value="">Semua stok</option>
                <option value="menipis" @selected(request('stok') === 'menipis')>Menipis</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="search" size="15"/> Filter</button>
        <a href="{{ route('barang.index') }}" class="btn btn-light">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th class="num">Harga Beli</th>
                    <th class="num">Harga Jual</th>
                    <th class="num">Stok</th>
                    <th class="num">Min.</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barang as $item)
                    <tr>
                        <td><span class="chip">{{ $item->kode }}</span></td>
                        <td>
                            <a href="{{ route('barang.show', $item) }}" class="cell-title">{{ $item->nama }}</a>
                            <div class="cell-sub">{{ $item->kategori }} &middot; {{ $item->satuan }}</div>
                        </td>
                        <td class="num">{{ rupiah($item->harga_beli) }}</td>
                        <td class="num strong">{{ rupiah($item->harga_jual) }}
                            @if ($item->hargaKhususAktif)
                                <div class="cell-sub" style="color:var(--ungu-600);">Khusus {{ rupiah($item->hargaKhususAktif->harga_jual) }}</div>
                            @endif
                        </td>
                        <td class="num">
                            <span class="badge {{ $item->stok <= $item->stok_minimum ? 'badge-merah' : 'badge-hijau' }}">{{ angka($item->stok) }}</span>
                            @if ($item->stok_rusak > 0)
                                <div class="cell-sub" style="color:var(--merah-600);">{{ $item->stok_rusak }} rusak</div>
                            @endif
                        </td>
                        <td class="num">{{ angka($item->stok_minimum) }}</td>
                        <td>
                            <span class="badge {{ $item->aktif ? 'badge-hijau' : 'badge-abu' }}">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="text-right">
                            <div class="flex gap-1" style="justify-content:flex-end;">
                                <a href="{{ route('barang.show', $item) }}" class="btn btn-ghost btn-sm" title="Detail"><x-icon name="eye" size="15"/></a>
                                <a href="{{ route('barang.edit', $item) }}" class="btn btn-light btn-sm" title="Ubah"><x-icon name="edit" size="14"/></a>
                                <form method="POST" action="{{ route('barang.toggle-aktif', $item) }}"
                                      data-konfirmasi="Ubah status barang {{ $item->nama }}? Data tidak akan dihapus.">
                                    @csrf
                                    <button type="submit" class="btn btn-light btn-sm" title="{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <x-icon name="{{ $item->aktif ? 'slash' : 'check' }}" size="14"/>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty">
                                <x-icon name="box" size="30"/>
                                <strong>Barang tidak ditemukan</strong>
                                Ubah kata kunci atau tambahkan barang baru.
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
