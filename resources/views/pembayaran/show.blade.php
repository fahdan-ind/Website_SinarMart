@extends('layouts.app')

@section('judul', 'Pembayaran '.$penerimaan->no_faktur)

@section('content')
@php
    $totalFaktur = $penerimaan->totalFaktur();
    $totalDibayar = $penerimaan->totalDibayar();
    $sisa = $penerimaan->sisaUtang();
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Pembayaran Pemasok</div>
        <h1>Faktur {{ $penerimaan->no_faktur }}</h1>
        <p>
            <span class="badge {{ $sisa <= 0.009 ? 'badge-hijau' : ($totalDibayar > 0 ? 'badge-amber' : 'badge-merah') }}">{{ $penerimaan->statusPembayaran() }}</span>
            <span class="badge {{ $penerimaan->status_bayar === 'tunai' ? 'badge-hijau' : 'badge-amber' }}">{{ $penerimaan->status_bayar === 'tunai' ? 'Tunai' : 'Utang' }}</span>
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('pembayaran.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Daftar Pembayaran</a>
        <a href="{{ route('penerimaan.show', $penerimaan) }}" class="btn btn-light"><x-icon name="truck" size="15"/> Detail Penerimaan</a>
    </div>
</div>

<div class="detail-grid">
    <div>
        <div class="card mb-3">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Rincian Faktur</h2>
                    <p class="card-sub">{{ $penerimaan->pemasok->nama ?? '-' }} &middot; {{ tanggal_id($penerimaan->tanggal) }}</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Barang</th><th class="num">Qty Faktur</th><th class="num">Harga Beli</th><th class="num">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($penerimaan->detail as $d)
                            <tr>
                                <td>
                                    <span class="cell-title">{{ $d->barang->nama ?? $d->kode_barang }}</span>
                                    <div class="cell-sub">{{ $d->kode_barang }} &middot; baik {{ $d->jumlah_baik }}, rusak {{ $d->jumlah_rusak }}</div>
                                </td>
                                <td class="num">{{ angka($d->jumlah_faktur) }}</td>
                                <td class="num">{{ rupiah($d->harga_beli) }}</td>
                                <td class="num strong">{{ rupiah($d->jumlah_faktur * $d->harga_beli) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="3" class="text-right">Total Faktur</th><th class="num">{{ rupiah($totalFaktur) }}</th></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Riwayat Pembayaran</h2>
                    <p class="card-sub">Setiap pembayaran tercatat dan tidak dapat dihapus</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th class="num">Jumlah</th><th>Metode</th><th>Dicatat oleh</th><th>Catatan</th></tr></thead>
                    <tbody>
                        @forelse ($penerimaan->pembayaran as $bayar)
                            <tr>
                                <td>{{ tanggal_id($bayar->tanggal) }}</td>
                                <td class="num strong">{{ rupiah($bayar->jumlah) }}</td>
                                <td><span class="chip">{{ ucfirst($bayar->metode) }}</span></td>
                                <td>{{ $bayar->dibuatOleh->nama ?? '-' }}</td>
                                <td class="wrap">{{ $bayar->catatan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty">Belum ada pembayaran untuk faktur ini.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        <div class="card mb-3">
            <div class="card-head"><div><h2 class="card-title">Ringkasan Utang</h2></div></div>
            <div class="card-body">
                <div class="summary-row">
                    <span class="label">Total faktur</span>
                    <strong>{{ rupiah($totalFaktur) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Sudah dibayar</span>
                    <strong>{{ rupiah($totalDibayar) }}</strong>
                </div>
                <div class="summary-row total">
                    <span class="label">Sisa utang</span>
                    <strong>{{ rupiah($sisa) }}</strong>
                </div>
                <dl class="kv mt-2">
                    <dt>Jatuh tempo</dt><dd>{{ $penerimaan->jatuh_tempo ? tanggal_id($penerimaan->jatuh_tempo) : 'Tunai / tidak ada' }}</dd>
                    <dt>Diverifikasi oleh</dt><dd>{{ $penerimaan->diverifikasiOleh->nama ?? '-' }}</dd>
                </dl>
            </div>
        </div>

        @if ($sisa > 0.009)
            <div class="card mb-3">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Catat Pembayaran</h2>
                        <p class="card-sub">Tidak boleh melebihi sisa utang</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('pembayaran.store', $penerimaan) }}">
                        @csrf
                        <div class="field mb-1">
                            <label for="tanggal">Tanggal Pembayaran</label>
                            <input id="tanggal" name="tanggal" type="date" class="input" value="{{ old('tanggal', today()->toDateString()) }}" required>
                        </div>
                        <div class="field mb-1">
                            <label for="jumlah">Jumlah (Rp)</label>
                            <input id="jumlah" name="jumlah" type="number" min="1" step="1" max="{{ (int) round($sisa) }}"
                                   class="input @error('jumlah') is-error @enderror" value="{{ old('jumlah', (int) round($sisa)) }}" required>
                            @error('jumlah')<span class="error-text">{{ $message }}</span>@enderror
                            <span class="hint">Maksimal {{ rupiah($sisa) }}.</span>
                        </div>
                        <div class="field mb-1">
                            <label for="metode">Metode</label>
                            <select id="metode" name="metode" class="select" required>
                                <option value="transfer" @selected(old('metode') === 'transfer')>Transfer bank</option>
                                <option value="tunai" @selected(old('metode') === 'tunai')>Tunai</option>
                            </select>
                        </div>
                        <div class="field mb-2">
                            <label for="catatan">Catatan</label>
                            <input id="catatan" name="catatan" type="text" class="input" maxlength="255" value="{{ old('catatan') }}"
                                   placeholder="Contoh: transfer BCA, bukti TF-0192">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" data-konfirmasi="Simpan pembayaran ini?">
                            <x-icon name="money" size="15"/> Simpan Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <div class="note">
            <strong>Pembayaran sebagian diperbolehkan.</strong><br>
            Status berubah menjadi <em>Dibayar Sebagian</em> sampai sisa utang nol, lalu menjadi <em>Lunas</em>.
            Semua perubahan tercatat pada jejak perubahan.
        </div>
    </div>
</div>
@endsection
