@extends('layouts.app')

@section('judul', 'Pesanan '.$pesanan->no_pesanan)

@section('content')
@php $total = $pesanan->totalNilai(); @endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Detail Pesanan</div>
        <h1>{{ $pesanan->no_pesanan }}</h1>
        <p>
            <span class="badge {{ match ($pesanan->status) {
                'draft' => 'badge-abu',
                'dikirim' => 'badge-biru',
                'dikonfirmasi' => 'badge-amber',
                'diterima' => 'badge-hijau',
                default => 'badge-merah',
            } }}">{{ $pesanan->labelStatus() }}</span>
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('pesanan.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Daftar Pesanan</a>
        @if ($pesanan->status === 'draft')
            <form method="POST" action="{{ route('pesanan.kirim', $pesanan) }}"
                  data-konfirmasi="Kirim pesanan ini ke pemasok? Pesanan yang sudah dikirim tidak dapat diubah menjadi draft lagi.">
                @csrf
                <button type="submit" class="btn btn-primary"><x-icon name="arrow-right" size="15"/> Kirim ke Pemasok</button>
            </form>
        @endif
        @if (in_array($pesanan->status, ['dikirim', 'dikonfirmasi'], true))
            <a href="{{ route('penerimaan.create', ['pesanan_id' => $pesanan->id]) }}" class="btn btn-primary">
                <x-icon name="truck" size="15"/> Catat Penerimaan
            </a>
        @endif
    </div>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Barang Dipesan</h2>
                <p class="card-sub">Rincian permintaan restok ke pemasok</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th class="num">Jumlah</th>
                        <th class="num">Harga Beli</th>
                        <th class="num">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pesanan->detail as $d)
                        <tr>
                            <td>
                                <span class="cell-title">{{ $d->barang->nama ?? $d->kode_barang }}</span>
                                <div class="cell-sub">{{ $d->kode_barang }} &middot; stok saat ini {{ $d->barang->stok ?? '-' }}</div>
                            </td>
                            <td class="num">{{ angka($d->jumlah) }}</td>
                            <td class="num">{{ rupiah($d->harga_beli) }}</td>
                            <td class="num strong">{{ rupiah($d->jumlah * $d->harga_beli) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-right">Estimasi Total</th>
                        <th class="num">{{ rupiah($total) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div>
        <div class="card mb-3">
            <div class="card-head"><div><h2 class="card-title">Informasi Pesanan</h2></div></div>
            <div class="card-body">
                <dl class="kv">
                    <dt>Pemasok</dt><dd>{{ $pesanan->pemasok->nama ?? '-' }}</dd>
                    <dt>Tanggal dibuat</dt><dd>{{ tanggal_id($pesanan->tanggal, true) }}</dd>
                    <dt>Dibuat oleh</dt><dd>{{ $pesanan->dibuatOleh->nama ?? '-' }}</dd>
                    <dt>Status</dt><dd>{{ $pesanan->labelStatus() }}</dd>
                    @if ($pesanan->dikonfirmasi_pada)
                        <dt>Dikonfirmasi</dt><dd>{{ tanggal_id($pesanan->dikonfirmasi_pada, true) }}</dd>
                    @endif
                </dl>
                @if ($pesanan->catatan)
                    <div class="divider"></div>
                    <div class="stat-label mb-1">Catatan</div>
                    <p class="mb-0" style="font-size:12.5px;">{{ $pesanan->catatan }}</p>
                @endif
            </div>
        </div>

        @if ($pesanan->penerimaan->isNotEmpty())
            <div class="card mb-3">
                <div class="card-head"><div><h2 class="card-title">Penerimaan Terkait</h2></div></div>
                <div class="card-body">
                    @foreach ($pesanan->penerimaan as $terima)
                        <div class="summary-row">
                            <span class="label">{{ $terima->no_faktur }} &middot; {{ tanggal_id($terima->tanggal) }}</span>
                            <a href="{{ route('penerimaan.show', $terima) }}" class="btn btn-ghost btn-sm">Lihat</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="note">
            <strong>Alur pesanan:</strong> Draft &rarr; Dikirim &rarr; Dikonfirmasi pemasok &rarr; Barang diterima.
            Pemasok dapat mengonfirmasi pengiriman dari portal pemasok, lalu admin gudang mencatat penerimaan faktur.
        </div>
    </div>
</div>
@endsection
