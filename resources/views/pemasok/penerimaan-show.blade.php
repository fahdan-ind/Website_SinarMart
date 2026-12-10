@extends('layouts.app')

@section('judul', 'Penerimaan '.$penerimaan->no_faktur)

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Portal Pemasok</div>
        <h1>Faktur {{ $penerimaan->no_faktur }}</h1>
        <p>
            <span class="badge {{ $penerimaan->status_verifikasi === 'disetujui' ? 'badge-hijau' : ($penerimaan->status_verifikasi === 'ditolak' ? 'badge-merah' : 'badge-amber') }}">{{ $penerimaan->labelVerifikasi() }}</span>
            <span class="badge {{ $penerimaan->statusPembayaran() === 'Lunas' ? 'badge-hijau' : 'badge-amber' }}">{{ $penerimaan->statusPembayaran() }}</span>
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('pemasok.penerimaan') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Daftar Penerimaan</a>
    </div>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Rincian Barang</h2>
                <p class="card-sub">Barang baik menambah stok; barang rusak dicatat sebagai kerugian toko</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Barang</th><th class="num">Faktur</th><th class="num">Baik</th><th class="num">Rusak</th><th class="num">Harga Beli</th><th class="num">Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($penerimaan->detail as $d)
                        <tr>
                            <td>
                                <span class="cell-title">{{ $d->barang->nama ?? $d->kode_barang }}</span>
                                <div class="cell-sub">{{ $d->kode_barang }}</div>
                            </td>
                            <td class="num">{{ angka($d->jumlah_faktur) }}</td>
                            <td class="num"><span class="badge badge-hijau">{{ angka($d->jumlah_baik) }}</span></td>
                            <td class="num"><span class="badge {{ $d->jumlah_rusak > 0 ? 'badge-merah' : 'badge-abu' }}">{{ angka($d->jumlah_rusak) }}</span></td>
                            <td class="num">{{ rupiah($d->harga_beli) }}</td>
                            <td class="num strong">{{ rupiah($d->jumlah_faktur * $d->harga_beli) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th colspan="5" class="text-right">Total Faktur</th><th class="num">{{ rupiah($penerimaan->totalFaktur()) }}</th></tr></tfoot>
            </table>
        </div>
    </div>

    <div>
        <div class="card mb-3">
            <div class="card-head"><div><h2 class="card-title">Status Pembayaran</h2></div></div>
            <div class="card-body">
                <div class="summary-row">
                    <span class="label">Total faktur</span>
                    <strong>{{ rupiah($penerimaan->totalFaktur()) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Sudah dibayar</span>
                    <strong>{{ rupiah($penerimaan->totalDibayar()) }}</strong>
                </div>
                <div class="summary-row total">
                    <span class="label">Sisa</span>
                    <strong>{{ rupiah($penerimaan->sisaUtang()) }}</strong>
                </div>
                <dl class="kv mt-2">
                    <dt>Tanggal faktur</dt><dd>{{ tanggal_id($penerimaan->tanggal) }}</dd>
                    <dt>Jatuh tempo</dt><dd>{{ $penerimaan->jatuh_tempo ? tanggal_id($penerimaan->jatuh_tempo) : '-' }}</dd>
                    <dt>Status bayar</dt><dd>{{ $penerimaan->status_bayar === 'tunai' ? 'Tunai' : 'Utang' }}</dd>
                </dl>
            </div>
        </div>

        @if ($penerimaan->pembayaran->isNotEmpty())
            <div class="card mb-3">
                <div class="card-head"><div><h2 class="card-title">Pembayaran Diterima</h2></div></div>
                <div class="card-body">
                    @foreach ($penerimaan->pembayaran as $bayar)
                        <div class="summary-row">
                            <span class="label">{{ tanggal_id($bayar->tanggal) }} &middot; {{ ucfirst($bayar->metode) }}</span>
                            <strong>{{ rupiah($bayar->jumlah) }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="note">
            <strong>Catatan.</strong><br>
            Halaman ini hanya menampilkan data faktur milik {{ $pemasok->nama }}. Pemasok tidak dapat mengubah
            status verifikasi maupun nilai pembayaran.
        </div>
    </div>
</div>
@endsection
