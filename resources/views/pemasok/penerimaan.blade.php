@extends('layouts.app')

@section('judul', 'Penerimaan Barang')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Portal Pemasok</div>
        <h1>Penerimaan Barang</h1>
        <p>Faktur yang dicatat Toko Sinar Mart untuk {{ $pemasok->nama }} beserta status verifikasinya.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>No. Faktur</th><th>Tanggal</th><th class="num">Jumlah Baik</th><th class="num">Jumlah Rusak</th><th class="num">Nilai Faktur</th><th>Verifikasi</th><th class="text-right">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($penerimaan as $terima)
                    <tr>
                        <td><a href="{{ route('pemasok.penerimaan.show', $terima) }}" class="cell-title">{{ $terima->no_faktur }}</a></td>
                        <td>{{ tanggal_id($terima->tanggal) }}</td>
                        <td class="num">{{ angka($terima->detail->sum('jumlah_baik')) }}</td>
                        <td class="num">
                            @if ($terima->detail->sum('jumlah_rusak') > 0)
                                <span class="badge badge-merah">{{ angka($terima->detail->sum('jumlah_rusak')) }}</span>
                            @else
                                <span class="muted">0</span>
                            @endif
                        </td>
                        <td class="num strong">{{ rupiah($terima->totalFaktur()) }}</td>
                        <td><span class="badge {{ $terima->status_verifikasi === 'disetujui' ? 'badge-hijau' : ($terima->status_verifikasi === 'ditolak' ? 'badge-merah' : 'badge-amber') }}">{{ $terima->labelVerifikasi() }}</span></td>
                        <td class="text-right">
                            <a href="{{ route('pemasok.penerimaan.show', $terima) }}" class="btn btn-light btn-sm"><x-icon name="eye" size="14"/> Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty">Belum ada penerimaan barang.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $penerimaan->links('partials.pagination') }}
</div>
@endsection
