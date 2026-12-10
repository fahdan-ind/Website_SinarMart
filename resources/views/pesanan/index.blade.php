@extends('layouts.app')

@section('judul', 'Pesanan Restok')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Pengadaan</div>
        <h1>Pesanan Restok</h1>
        <p>Buat dan kirim pesanan ke pemasok. Pemasok mengonfirmasi pengiriman dari portal mereka.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('pesanan.create') }}" class="btn btn-primary"><x-icon name="plus" size="15"/> Buat Pesanan</a>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="file"/></div></div>
        <div class="stat-label">Draft</div>
        <div class="stat-value">{{ angka($ringkasan['draft']) }}</div>
        <div class="stat-note">Belum dikirim ke pemasok</div>
    </div>
    <div class="stat biru">
        <div class="stat-top"><div class="stat-icon"><x-icon name="truck"/></div></div>
        <div class="stat-label">Dikirim</div>
        <div class="stat-value">{{ angka($ringkasan['dikirim']) }}</div>
        <div class="stat-note">Menunggu konfirmasi pemasok</div>
    </div>
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="check-circle"/></div></div>
        <div class="stat-label">Dikonfirmasi</div>
        <div class="stat-value">{{ angka($ringkasan['dikonfirmasi']) }}</div>
        <div class="stat-note">Barang dalam perjalanan</div>
    </div>
    <div class="stat ungu">
        <div class="stat-top"><div class="stat-icon"><x-icon name="box"/></div></div>
        <div class="stat-label">Diterima</div>
        <div class="stat-value">{{ angka($ringkasan['diterima']) }}</div>
        <div class="stat-note">Sudah tercatat penerimaan</div>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('pesanan.index') }}" class="filter-bar">
        <div class="field grow">
            <label for="q">Cari pesanan</label>
            <input id="q" name="q" type="search" class="input" value="{{ request('q') }}" placeholder="Nomor pesanan atau nama pemasok...">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status" class="select">
                <option value="">Semua status</option>
                @foreach (['draft' => 'Draft', 'dikirim' => 'Dikirim', 'dikonfirmasi' => 'Dikonfirmasi', 'diterima' => 'Diterima', 'dibatalkan' => 'Dibatalkan'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="filter" size="15"/> Filter</button>
        <a href="{{ route('pesanan.index') }}" class="btn btn-light">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pemasok</th>
                    <th>Tanggal</th>
                    <th class="num">Item</th>
                    <th class="num">Nilai</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesanan as $po)
                    <tr>
                        <td><a href="{{ route('pesanan.show', $po) }}" class="cell-title">{{ $po->no_pesanan }}</a></td>
                        <td>{{ $po->pemasok->nama ?? '-' }}</td>
                        <td>{{ tanggal_id($po->tanggal) }}</td>
                        <td class="num">{{ angka($po->detail->count()) }}</td>
                        <td class="num strong">{{ rupiah($po->totalNilai()) }}</td>
                        <td>
                            <span class="badge {{ match ($po->status) {
                                'draft' => 'badge-abu',
                                'dikirim' => 'badge-biru',
                                'dikonfirmasi' => 'badge-amber',
                                'diterima' => 'badge-hijau',
                                default => 'badge-merah',
                            } }}">{{ $po->labelStatus() }}</span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('pesanan.show', $po) }}" class="btn btn-light btn-sm"><x-icon name="eye" size="14"/> Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <x-icon name="clipboard" size="30"/>
                                <strong>Belum ada pesanan</strong>
                                Buat pesanan restok untuk barang yang stoknya menipis.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $pesanan->links('partials.pagination') }}
</div>
@endsection
