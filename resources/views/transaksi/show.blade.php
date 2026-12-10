@extends('layouts.app')

@section('judul', 'Transaksi '.$transaksi->no_transaksi)

@section('content')
@php $bolehTandai = auth()->user()->peran === 'pemilik' && $transaksi->status === 'lunas'; @endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Detail Transaksi</div>
        <h1>{{ $transaksi->no_transaksi }}</h1>
        <p>
            <span class="badge {{ badge_status_transaksi($transaksi->status) }}">
                {{ $transaksi->status === 'diduga_duplikat' ? 'Diduga Duplikat' : ucfirst($transaksi->status) }}
            </span>
            <span class="chip">{{ strtoupper($transaksi->metode) }}</span>
            <span class="muted">{{ tanggal_id($transaksi->waktu, true) }}</span>
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('transaksi.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Riwayat Transaksi</a>
        <a href="{{ route('retur.create', ['transaksi_id' => $transaksi->id]) }}" class="btn btn-light"><x-icon name="rotate" size="15"/> Ajukan Retur</a>
    </div>
</div>

@if ($transaksi->isDidugaDuplikat())
    <div class="alert alert-amber">
        <x-icon name="alert" size="17"/>
        <div>
            Transaksi ini ditandai <strong>diduga duplikat</strong>. Nilai dan barang tidak diubah. Alasan penandaan tersimpan pada
            <a href="{{ route('jejak.index', ['q' => $transaksi->no_transaksi]) }}">jejak perubahan</a>.
        </div>
    </div>
@endif

<div class="detail-grid">
    <div>
        <div class="card mb-3">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Barang Terjual</h2>
                    <p class="card-sub">Harga satuan dan harga beli saat transaksi terjadi</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="num">Qty</th>
                            <th class="num">Harga Satuan</th>
                            <th class="num">Harga Beli</th>
                            <th class="num">Subtotal</th>
                            <th class="num">Laba</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaksi->detail as $d)
                            <tr>
                                <td>
                                    <span class="cell-title">{{ $d->barang->nama ?? $d->kode_barang }}</span>
                                    <div class="cell-sub">{{ $d->kode_barang }}</div>
                                </td>
                                <td class="num">{{ angka($d->jumlah) }}</td>
                                <td class="num">{{ rupiah($d->harga_satuan) }}</td>
                                <td class="num">{{ rupiah($d->harga_beli) }}</td>
                                <td class="num strong">{{ rupiah($d->jumlah * $d->harga_satuan) }}</td>
                                <td class="num" style="color:var(--hijau-600);">{{ rupiah($d->laba()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($transaksi->retur->isNotEmpty())
            <div class="card mb-3">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Retur Terkait</h2>
                        <p class="card-sub">Pengembalian barang dari transaksi ini</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>No. Retur</th><th>Barang</th><th class="num">Qty</th><th>Layak Jual</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($transaksi->retur as $r)
                                <tr>
                                    <td><a href="{{ route('retur.show', $r) }}" class="cell-title">{{ $r->no_retur }}</a></td>
                                    <td>{{ $r->barang->nama ?? $r->kode_barang }}</td>
                                    <td class="num">{{ angka($r->jumlah) }}</td>
                                    <td><span class="badge {{ $r->layak_jual ? 'badge-hijau' : 'badge-amber' }}">{{ $r->layak_jual ? 'Ya' : 'Tidak' }}</span></td>
                                    <td><span class="badge {{ $r->status === 'disetujui' ? 'badge-hijau' : ($r->status === 'ditolak' ? 'badge-merah' : 'badge-amber') }}">{{ $r->labelStatus() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($bolehTandai)
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Tandai Diduga Duplikat</h2>
                        <p class="card-sub">Hanya pemilik. Transaksi tidak dihapus dan nilainya tidak diubah.</p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($kandidat->isNotEmpty())
                        <div class="note amber mb-2">
                            <strong>Kandidat duplikat ditemukan:</strong>
                            @foreach ($kandidat as $k)
                                <div style="margin-top:4px;">
                                    {{ $k->no_a }} &harr; {{ $k->no_b }} &middot;
                                    total {{ rupiah($k->total) }} &middot;
                                    selisih {{ angka($k->selisih_detik) }} detik
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="muted" style="font-size:12px;">Tidak ada transaksi lain dengan total sama pada shift dan waktu berdekatan.</p>
                    @endif

                    <form method="POST" action="{{ route('transaksi.tandai-duplikat', $transaksi) }}">
                        @csrf
                        <div class="field mb-2">
                            <label for="alasan">Alasan penandaan <span style="color:var(--merah-600);">*</span></label>
                            <textarea id="alasan" name="alasan" class="textarea" minlength="10" maxlength="255" required
                                      placeholder="Contoh: input ganda oleh kasir, pelanggan yang sama, selang 40 detik"></textarea>
                            <span class="hint">Minimal 10 karakter. Alasan masuk ke jejak perubahan.</span>
                        </div>
                        <button type="submit" class="btn btn-amber" data-konfirmasi="Tandai transaksi ini sebagai diduga duplikat?">
                            <x-icon name="alert" size="15"/> Tandai Diduga Duplikat
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div>
        <div class="card mb-3">
            <div class="card-head"><div><h2 class="card-title">Ringkasan Pembayaran</h2></div></div>
            <div class="card-body">
                <div class="summary-row">
                    <span class="label">Subtotal</span>
                    <strong>{{ rupiah($transaksi->subtotal) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Diskon</span>
                    <strong>{{ rupiah($transaksi->diskon) }}</strong>
                </div>
                @if ((float) $transaksi->diskon_manual > 0)
                    <div class="summary-row">
                        <span class="label">Diskon manual</span>
                        <strong>{{ rupiah($transaksi->diskon_manual) }}</strong>
                    </div>
                @endif
                <div class="summary-row total">
                    <span class="label">Total</span>
                    <strong>{{ rupiah($transaksi->total) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Nominal bayar</span>
                    <strong>{{ rupiah($transaksi->nominal_bayar) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Kembalian</span>
                    <strong>{{ rupiah($transaksi->kembalian) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Metode</span>
                    <strong>{{ $transaksi->labelMetode() }}</strong>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2 class="card-title">Informasi Shift</h2></div></div>
            <div class="card-body">
                <dl class="kv">
                    <dt>Kasir</dt><dd>{{ $transaksi->shift->kasir->nama ?? '-' }}</dd>
                    <dt>Shift</dt><dd>#{{ $transaksi->shift_id }}</dd>
                    <dt>Waktu buka</dt><dd>{{ tanggal_id($transaksi->shift->waktu_buka ?? null, true) }}</dd>
                    <dt>Status shift</dt>
                    <dd>
                        @if ($transaksi->shift && $transaksi->shift->isTerbuka())
                            <span class="badge badge-hijau">Terbuka</span>
                        @else
                            <span class="badge badge-abu">Tertutup</span>
                        @endif
                    </dd>
                </dl>
                @if ($transaksi->diskonOleh)
                    <div class="divider"></div>
                    <div class="stat-label">Diskon disetujui oleh</div>
                    <strong>{{ $transaksi->diskonOleh->nama }}</strong>
                @endif
                <div class="divider"></div>
                <a href="{{ route('shift.show', $transaksi->shift_id) }}" class="btn btn-light btn-block">Lihat rekap shift</a>
            </div>
        </div>
    </div>
</div>
@endsection
