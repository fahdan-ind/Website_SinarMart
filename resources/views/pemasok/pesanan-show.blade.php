@extends('layouts.app')

@section('judul', 'Pesanan '.$pesanan->no_pesanan)

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Portal Pemasok</div>
        <h1>{{ $pesanan->no_pesanan }}</h1>
        <p>
            <span class="badge {{ $pesanan->status === 'dikirim' ? 'badge-amber' : ($pesanan->status === 'dikonfirmasi' ? 'badge-biru' : 'badge-abu') }}">{{ $pesanan->labelStatus() }}</span>
            <span class="muted">{{ tanggal_id($pesanan->tanggal) }}</span>
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('pemasok.pesanan') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Daftar Pesanan</a>
        @if ($pesanan->status === 'dikirim')
            <form method="POST" action="{{ route('pemasok.pesanan.konfirmasi', $pesanan) }}"
                  data-konfirmasi="Konfirmasi bahwa barang untuk pesanan ini sudah dikirim?">
                @csrf
                <button type="submit" class="btn btn-primary"><x-icon name="truck" size="15"/> Konfirmasi Pengiriman</button>
            </form>
        @endif
    </div>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Barang Dipesan</h2>
                <p class="card-sub">Siapkan barang sesuai jumlah dan harga di bawah</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Barang</th><th class="num">Jumlah</th><th class="num">Harga Beli</th><th class="num">Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($pesanan->detail as $d)
                        <tr>
                            <td>
                                <span class="cell-title">{{ $d->barang->nama ?? $d->kode_barang }}</span>
                                <div class="cell-sub">{{ $d->kode_barang }}</div>
                            </td>
                            <td class="num">{{ angka($d->jumlah) }}</td>
                            <td class="num">{{ rupiah($d->harga_beli) }}</td>
                            <td class="num strong">{{ rupiah($d->jumlah * $d->harga_beli) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th colspan="3" class="text-right">Total</th><th class="num">{{ rupiah($pesanan->totalNilai()) }}</th></tr></tfoot>
            </table>
        </div>
    </div>

    <div>
        <div class="card mb-3">
            <div class="card-head"><div><h2 class="card-title">Informasi</h2></div></div>
            <div class="card-body">
                <dl class="kv">
                    <dt>Pemesan</dt><dd>Toko Sinar Mart</dd>
                    <dt>Dibuat oleh</dt><dd>{{ $pesanan->dibuatOleh->nama ?? '-' }}</dd>
                    <dt>Tanggal</dt><dd>{{ tanggal_id($pesanan->tanggal) }}</dd>
                    <dt>Status</dt><dd>{{ $pesanan->labelStatus() }}</dd>
                    @if ($pesanan->dikonfirmasi_pada)
                        <dt>Dikonfirmasi</dt><dd>{{ tanggal_id($pesanan->dikonfirmasi_pada, true) }}</dd>
                    @endif
                </dl>
                @if ($pesanan->catatan)
                    <div class="divider"></div>
                    <div class="stat-label mb-1">Catatan dari toko</div>
                    <p class="mb-0" style="font-size:12.5px;">{{ $pesanan->catatan }}</p>
                @endif
            </div>
        </div>

        <div class="note">
            <strong>Konfirmasi pengiriman.</strong><br>
            Tombol konfirmasi hanya muncul saat pesanan berstatus <em>Dikirim</em>. Setelah dikonfirmasi, admin gudang
            akan mencocokkan barang dan faktur saat barang tiba.
        </div>
    </div>
</div>
@endsection
