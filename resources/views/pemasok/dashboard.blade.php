@extends('layouts.app')

@section('judul', 'Portal Pemasok')

@section('content')
<div class="hero">
    <div class="eyebrow" style="color:#fddd32;">Portal Pemasok</div>
    <h1>{{ $pemasok->nama }}</h1>
    <p>Pantau pesanan masuk, konfirmasi pengiriman, dan lihat status pembayaran faktur Anda.</p>
    <div class="hero-meta">
        <div><span>Pesanan perlu konfirmasi</span><strong>{{ angka($ringkasan['pesanan_dikirim']) }}</strong></div>
        <div><span>Sudah dikonfirmasi</span><strong>{{ angka($ringkasan['pesanan_dikonfirmasi']) }}</strong></div>
        <div><span>Penerimaan menunggu verifikasi</span><strong>{{ angka($ringkasan['penerimaan_menunggu']) }}</strong></div>
        <div><span>Sisa pembayaran</span><strong>{{ rupiah($ringkasan['sisa_utang']) }}</strong></div>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="clipboard"/></div></div>
        <div class="stat-label">Pesanan Dikirim</div>
        <div class="stat-value">{{ angka($ringkasan['pesanan_dikirim']) }}</div>
        <div class="stat-note">Menunggu konfirmasi Anda</div>
    </div>
    <div class="stat biru">
        <div class="stat-top"><div class="stat-icon"><x-icon name="truck"/></div></div>
        <div class="stat-label">Sudah Dikonfirmasi</div>
        <div class="stat-value">{{ angka($ringkasan['pesanan_dikonfirmasi']) }}</div>
        <div class="stat-note">Barang dalam perjalanan</div>
    </div>
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="check-circle"/></div></div>
        <div class="stat-label">Penerimaan Disetujui</div>
        <div class="stat-value">{{ angka($ringkasan['penerimaan_disetujui']) }}</div>
        <div class="stat-note">Faktur sudah diverifikasi</div>
    </div>
    <div class="stat ungu">
        <div class="stat-top"><div class="stat-icon"><x-icon name="money"/></div></div>
        <div class="stat-label">Total Faktur</div>
        <div class="stat-value" style="font-size:19px;">{{ rupiah($ringkasan['total_faktur']) }}</div>
        <div class="stat-note">Sisa {{ rupiah($ringkasan['sisa_utang']) }}</div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Pesanan Terbaru</h2>
                <p class="card-sub">Konfirmasi pengiriman dari halaman detail pesanan</p>
            </div>
            <a href="{{ route('pemasok.pesanan') }}" class="btn btn-ghost btn-sm">Semua <x-icon name="arrow-right" size="14"/></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th class="num">Item</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($pesanan as $po)
                        <tr>
                            <td><a href="{{ route('pemasok.pesanan.show', $po) }}" class="cell-title">{{ $po->no_pesanan }}</a></td>
                            <td>{{ tanggal_id($po->tanggal) }}</td>
                            <td class="num">{{ angka($po->detail->count()) }}</td>
                            <td><span class="badge {{ $po->status === 'dikirim' ? 'badge-amber' : ($po->status === 'dikonfirmasi' ? 'badge-biru' : 'badge-abu') }}">{{ $po->labelStatus() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty">Belum ada pesanan untuk Anda.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Penerimaan Barang Terbaru</h2>
                <p class="card-sub">Status verifikasi faktur oleh pemilik toko</p>
            </div>
            <a href="{{ route('pemasok.penerimaan') }}" class="btn btn-ghost btn-sm">Semua <x-icon name="arrow-right" size="14"/></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Faktur</th><th>Tanggal</th><th class="num">Nilai</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($penerimaan as $terima)
                        <tr>
                            <td><a href="{{ route('pemasok.penerimaan.show', $terima) }}" class="cell-title">{{ $terima->no_faktur }}</a></td>
                            <td>{{ tanggal_id($terima->tanggal) }}</td>
                            <td class="num">{{ rupiah($terima->totalFaktur()) }}</td>
                            <td><span class="badge {{ $terima->status_verifikasi === 'disetujui' ? 'badge-hijau' : ($terima->status_verifikasi === 'ditolak' ? 'badge-merah' : 'badge-amber') }}">{{ $terima->labelVerifikasi() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty">Belum ada penerimaan.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
