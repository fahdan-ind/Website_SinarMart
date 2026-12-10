@extends('layouts.app')

@section('judul', 'Status Pembayaran')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Portal Pemasok</div>
        <h1>Status Pembayaran</h1>
        <p>Rekap faktur yang sudah diverifikasi toko beserta sisa pembayarannya.</p>
    </div>
</div>

<div class="grid grid-3 mb-3">
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="receipt"/></div></div>
        <div class="stat-label">Total Faktur</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['total_faktur']) }}</div>
        <div class="stat-note">Penerimaan disetujui</div>
    </div>
    <div class="stat biru">
        <div class="stat-top"><div class="stat-icon"><x-icon name="check-circle"/></div></div>
        <div class="stat-label">Sudah Dibayar</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['total_dibayar']) }}</div>
        <div class="stat-note">Akumulasi pembayaran</div>
    </div>
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="money"/></div></div>
        <div class="stat-label">Sisa Pembayaran</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['sisa']) }}</div>
        <div class="stat-note">Belum dibayar toko</div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Faktur</th><th>Tanggal</th><th class="num">Total</th><th class="num">Dibayar</th><th class="num">Sisa</th><th>Jatuh Tempo</th><th>Status</th><th class="text-right">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($penerimaan as $terima)
                    <tr>
                        <td><a href="{{ route('pemasok.penerimaan.show', $terima) }}" class="cell-title">{{ $terima->no_faktur }}</a></td>
                        <td>{{ tanggal_id($terima->tanggal) }}</td>
                        <td class="num">{{ rupiah($terima->totalFaktur()) }}</td>
                        <td class="num">{{ rupiah($terima->totalDibayar()) }}</td>
                        <td class="num strong">{{ rupiah($terima->sisaUtang()) }}</td>
                        <td>{{ $terima->jatuh_tempo ? tanggal_id($terima->jatuh_tempo) : '-' }}</td>
                        <td><span class="badge {{ $terima->statusPembayaran() === 'Lunas' ? 'badge-hijau' : ($terima->totalDibayar() > 0 ? 'badge-amber' : 'badge-merah') }}">{{ $terima->statusPembayaran() }}</span></td>
                        <td class="text-right">
                            <a href="{{ route('pemasok.penerimaan.show', $terima) }}" class="btn btn-light btn-sm">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty">Belum ada faktur disetujui.</div></td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2" class="text-right">Total</th>
                    <th class="num">{{ rupiah($ringkasan['total_faktur']) }}</th>
                    <th class="num">{{ rupiah($ringkasan['total_dibayar']) }}</th>
                    <th class="num">{{ rupiah($ringkasan['sisa']) }}</th>
                    <th colspan="3"></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
