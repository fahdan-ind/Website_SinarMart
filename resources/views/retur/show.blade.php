@extends('layouts.app')

@section('judul', 'Retur '.$retur->no_retur)

@section('content')
@php
    $hargaSatuan = optional($retur->transaksi->detail->firstWhere('kode_barang', $retur->kode_barang))->harga_satuan ?? 0;
    $nilaiRetur = (float) $hargaSatuan * (int) $retur->jumlah;
    $bolehSetujui = auth()->user()->peran === 'pemilik' && $retur->status === 'menunggu';
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Detail Retur</div>
        <h1>{{ $retur->no_retur }}</h1>
        <p>
            <span class="badge {{ $retur->status === 'disetujui' ? 'badge-hijau' : ($retur->status === 'ditolak' ? 'badge-merah' : 'badge-amber') }}">
                {{ $retur->labelStatus() }}
            </span>
            <span class="badge {{ $retur->layak_jual ? 'badge-hijau' : 'badge-amber' }}">
                {{ $retur->layak_jual ? 'Layak dijual kembali' : 'Tidak layak jual' }}
            </span>
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('retur.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Daftar Retur</a>
        <a href="{{ route('transaksi.show', $retur->transaksi_id) }}" class="btn btn-light"><x-icon name="receipt" size="15"/> Transaksi Asal</a>
    </div>
</div>

<div class="detail-grid">
    <div>
        <div class="card mb-3">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Barang Diretur</h2>
                    <p class="card-sub">Nilai dihitung dari harga satuan saat transaksi</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Barang</th><th class="num">Qty</th><th class="num">Harga Satuan</th><th class="num">Nilai</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <span class="cell-title">{{ $retur->barang->nama ?? $retur->kode_barang }}</span>
                                <div class="cell-sub">{{ $retur->kode_barang }}</div>
                            </td>
                            <td class="num">{{ angka($retur->jumlah) }}</td>
                            <td class="num">{{ rupiah($hargaSatuan) }}</td>
                            <td class="num strong">{{ rupiah($nilaiRetur) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-body">
                <dl class="kv">
                    <dt>Alasan retur</dt><dd>{{ $retur->alasan }}</dd>
                    <dt>Tindakan</dt><dd>{{ $retur->tindakan === 'uang_kembali' ? 'Uang kembali ke pelanggan' : 'Tukar barang' }}</dd>
                    <dt>Kondisi</dt><dd>{{ $retur->layak_jual ? 'Layak dijual kembali' : 'Tidak layak jual / rusak' }}</dd>
                    <dt>Diajukan</dt><dd>{{ tanggal_id($retur->waktu, true) }}</dd>
                    <dt>Diputuskan oleh</dt><dd>{{ $retur->disetujuiOleh->nama ?? 'Belum diputuskan' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Barang pada Transaksi Asal</h2>
                    <p class="card-sub">{{ $retur->transaksi->no_transaksi ?? '-' }} &middot; {{ tanggal_id($retur->transaksi->waktu ?? null, true) }}</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Barang</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($retur->transaksi->detail as $d)
                            <tr @if ($d->kode_barang === $retur->kode_barang) style="background:var(--hijau-50);" @endif>
                                <td>{{ $d->barang->nama ?? $d->kode_barang }}</td>
                                <td class="num">{{ angka($d->jumlah) }}</td>
                                <td class="num">{{ rupiah($d->harga_satuan) }}</td>
                                <td class="num">{{ rupiah($d->jumlah * $d->harga_satuan) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        <div class="card mb-3">
            <div class="card-head"><div><h2 class="card-title">Ringkasan</h2></div></div>
            <div class="card-body">
                <div class="summary-row">
                    <span class="label">Nilai retur</span>
                    <strong>{{ rupiah($nilaiRetur) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Dampak stok jual</span>
                    <strong>{{ $retur->status === 'disetujui' && $retur->layak_jual ? '+'.angka($retur->jumlah) : '0' }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Dampak stok rusak</span>
                    <strong>{{ $retur->status === 'disetujui' && ! $retur->layak_jual ? '+'.angka($retur->jumlah) : '0' }}</strong>
                </div>
                <div class="summary-row total">
                    <span class="label">Status</span>
                    <strong>{{ $retur->labelStatus() }}</strong>
                </div>
            </div>
        </div>

        @if ($bolehSetujui)
            <div class="card mb-3">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Persetujuan Pemilik</h2>
                        <p class="card-sub">Keputusan ini mengubah stok</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('retur.setujui', $retur) }}">
                        @csrf
                        <div class="field mb-1">
                            <label for="keputusan">Keputusan</label>
                            <select id="keputusan" name="keputusan" class="select" required>
                                <option value="setuju">Setujui retur</option>
                                <option value="tolak">Tolak retur</option>
                            </select>
                        </div>
                        <div class="field mb-2">
                            <label for="alasan">Catatan (opsional)</label>
                            <textarea id="alasan" name="alasan" class="textarea" maxlength="255" placeholder="Contoh: barang diterima kembali dalam kondisi baik"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" data-konfirmasi="Simpan keputusan retur ini?">
                            <x-icon name="shield" size="15"/> Simpan Keputusan
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <div class="note">
            <strong>Pemisahan stok.</strong><br>
            Barang layak jual kembali ke stok jual. Barang tidak layak jual masuk ke <strong>stok rusak</strong> dan tidak
            boleh dijual. Pemisahan ini menjaga laporan stok dan kerugian tetap akurat.
        </div>
    </div>
</div>
@endsection
