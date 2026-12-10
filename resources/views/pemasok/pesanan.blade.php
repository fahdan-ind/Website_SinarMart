@extends('layouts.app')

@section('judul', 'Pesanan Masuk')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Portal Pemasok</div>
        <h1>Pesanan Masuk</h1>
        <p>Pesanan dari Toko Sinar Mart untuk {{ $pemasok->nama }}. Konfirmasi pengiriman setelah barang disiapkan.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>No. Pesanan</th><th>Tanggal</th><th class="num">Item</th><th class="num">Nilai</th><th>Status</th><th class="text-right">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($pesanan as $po)
                    <tr>
                        <td><a href="{{ route('pemasok.pesanan.show', $po) }}" class="cell-title">{{ $po->no_pesanan }}</a></td>
                        <td>{{ tanggal_id($po->tanggal) }}</td>
                        <td class="num">{{ angka($po->detail->count()) }}</td>
                        <td class="num strong">{{ rupiah($po->totalNilai()) }}</td>
                        <td><span class="badge {{ $po->status === 'dikirim' ? 'badge-amber' : ($po->status === 'dikonfirmasi' ? 'badge-biru' : ($po->status === 'diterima' ? 'badge-hijau' : 'badge-abu')) }}">{{ $po->labelStatus() }}</span></td>
                        <td class="text-right">
                            <a href="{{ route('pemasok.pesanan.show', $po) }}" class="btn btn-light btn-sm"><x-icon name="eye" size="14"/> Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty">Belum ada pesanan.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $pesanan->links('partials.pagination') }}
</div>
@endsection
