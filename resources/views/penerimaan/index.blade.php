@extends('layouts.app')

@section('judul', 'Penerimaan Barang')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Pengadaan</div>
        <h1>Penerimaan Barang</h1>
        <p>Catat kedatangan barang dari pemasok. Stok baru bertambah setelah pemilik memverifikasi penerimaan.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('penerimaan.create') }}" class="btn btn-primary"><x-icon name="plus" size="15"/> Catat Penerimaan</a>
    </div>
</div>

<div class="grid grid-3 mb-3">
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="clock"/></div></div>
        <div class="stat-label">Menunggu Verifikasi</div>
        <div class="stat-value">{{ angka($ringkasan['menunggu']) }}</div>
        <div class="stat-note">Nilai faktur {{ rupiah($ringkasan['nilai_menunggu']) }}</div>
    </div>
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="check-circle"/></div></div>
        <div class="stat-label">Disetujui</div>
        <div class="stat-value">{{ angka($ringkasan['disetujui']) }}</div>
        <div class="stat-note">Stok sudah ditambahkan</div>
    </div>
    <div class="stat merah">
        <div class="stat-top"><div class="stat-icon"><x-icon name="x"/></div></div>
        <div class="stat-label">Ditolak</div>
        <div class="stat-value">{{ angka($ringkasan['ditolak']) }}</div>
        <div class="stat-note">Stok tidak berubah</div>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('penerimaan.index') }}" class="filter-bar">
        <div class="field grow">
            <label for="q">Cari faktur / pemasok</label>
            <input id="q" name="q" type="search" class="input" value="{{ request('q') }}" placeholder="Nomor faktur atau nama pemasok...">
        </div>
        <div class="field">
            <label for="status">Status verifikasi</label>
            <select id="status" name="status" class="select">
                <option value="">Semua status</option>
                <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu</option>
                <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
                <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
            </select>
        </div>
        <div class="field">
            <label for="pemasok_id">Pemasok</label>
            <select id="pemasok_id" name="pemasok_id" class="select">
                <option value="">Semua pemasok</option>
                @foreach ($pemasok as $p)
                    <option value="{{ $p->id }}" @selected((string) request('pemasok_id') === (string) $p->id)>{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="filter" size="15"/> Filter</button>
        <a href="{{ route('penerimaan.index') }}" class="btn btn-light">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Faktur</th>
                    <th>Pemasok</th>
                    <th>Tanggal</th>
                    <th class="num">Item</th>
                    <th class="num">Nilai Faktur</th>
                    <th>Pembayaran</th>
                    <th>Verifikasi</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($penerimaan as $terima)
                    <tr>
                        <td><a href="{{ route('penerimaan.show', $terima) }}" class="cell-title">{{ $terima->no_faktur }}</a></td>
                        <td>{{ $terima->pemasok->nama ?? '-' }}</td>
                        <td>{{ tanggal_id($terima->tanggal) }}</td>
                        <td class="num">{{ angka($terima->detail_count) }}</td>
                        <td class="num strong">{{ rupiah($terima->totalFaktur()) }}</td>
                        <td>
                            <span class="badge {{ $terima->status_bayar === 'tunai' ? 'badge-hijau' : 'badge-amber' }}">
                                {{ $terima->status_bayar === 'tunai' ? 'Tunai' : 'Utang' }}
                            </span>
                            @if ($terima->status_bayar === 'utang' && $terima->jatuh_tempo)
                                <div class="cell-sub">Jatuh tempo {{ tanggal_id($terima->jatuh_tempo) }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $terima->status_verifikasi === 'disetujui' ? 'badge-hijau' : ($terima->status_verifikasi === 'ditolak' ? 'badge-merah' : 'badge-amber') }}">
                                {{ $terima->labelVerifikasi() }}
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('penerimaan.show', $terima) }}" class="btn btn-light btn-sm"><x-icon name="eye" size="14"/> Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty">
                                <x-icon name="truck" size="30"/>
                                <strong>Belum ada penerimaan</strong>
                                Catat penerimaan barang pertama dari pemasok.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $penerimaan->links('partials.pagination') }}
</div>
@endsection
