@extends('layouts.app')

@section('judul', 'Penerimaan '.$penerimaan->no_faktur)

@section('content')
@php
    $bolehVerifikasi = auth()->user()->peran === 'pemilik' && $penerimaan->status_verifikasi === 'menunggu';
    $totalFaktur = $penerimaan->totalFaktur();
    $totalBaik = (int) $penerimaan->detail->sum('jumlah_baik');
    $totalRusak = (int) $penerimaan->detail->sum('jumlah_rusak');
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Detail Penerimaan</div>
        <h1>Faktur {{ $penerimaan->no_faktur }}</h1>
        <p>
            <span class="badge {{ $penerimaan->status_verifikasi === 'disetujui' ? 'badge-hijau' : ($penerimaan->status_verifikasi === 'ditolak' ? 'badge-merah' : 'badge-amber') }}">
                {{ $penerimaan->labelVerifikasi() }}
            </span>
            <span class="badge {{ $penerimaan->status_bayar === 'tunai' ? 'badge-hijau' : 'badge-amber' }}">
                {{ $penerimaan->status_bayar === 'tunai' ? 'Tunai' : 'Utang' }}
            </span>
            @if ($penerimaan->pesanan)
                <span class="badge badge-biru">Pesanan {{ $penerimaan->pesanan->no_pesanan }}</span>
            @endif
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('penerimaan.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Daftar Penerimaan</a>
        @if ($penerimaan->status_verifikasi === 'disetujui' && $penerimaan->status_bayar === 'utang')
            <a href="{{ route('pembayaran.show', $penerimaan) }}" class="btn btn-primary"><x-icon name="money" size="15"/> Catat Pembayaran</a>
        @endif
    </div>
</div>

@if ($penerimaan->status_verifikasi === 'menunggu')
    <div class="alert alert-amber">
        <x-icon name="clock" size="17"/>
        <div>
            Penerimaan ini <strong>belum menambah stok jual</strong>. Pemilik harus memverifikasi terlebih dahulu.
            Setelah disetujui, hanya jumlah barang baik yang masuk ke stok; jumlah rusak dicatat sebagai kerugian.
        </div>
    </div>
@endif

<div class="detail-grid">
    <div>
        <div class="card mb-3">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Rincian Barang</h2>
                    <p class="card-sub">Jumlah faktur, kondisi barang, dan harga beli</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="num">Faktur</th>
                            <th class="num">Baik</th>
                            <th class="num">Rusak</th>
                            <th class="num">Harga Beli</th>
                            <th class="num">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penerimaan->detail as $d)
                            <tr>
                                <td>
                                    <span class="cell-title">{{ $d->barang->nama ?? $d->kode_barang }}</span>
                                    <div class="cell-sub">{{ $d->kode_barang }}
                                        @if ($d->catatan) &middot; {{ $d->catatan }} @endif
                                    </div>
                                    @if ($d->jumlah_rusak > 0 && $penerimaan->status_verifikasi === 'disetujui' && auth()->user()->peran === 'pemilik')
                                        <form method="POST" action="{{ route('penerimaan.keputusan-rusak', [$penerimaan, $d->id]) }}"
                                              class="flex gap-1 mt-1" style="align-items:center;">
                                            @csrf
                                            <select name="keputusan" class="select" style="padding:5px 8px; font-size:11px; width:auto;" required>
                                                <option value="dikembalikan">Dikembalikan ke pemasok</option>
                                                <option value="dibuang">Dibuang</option>
                                                <option value="dijual_murah">Dijual murah</option>
                                            </select>
                                            <button type="submit" class="btn btn-amber btn-sm">Putuskan</button>
                                        </form>
                                    @endif
                                </td>
                                <td class="num">{{ angka($d->jumlah_faktur) }}</td>
                                <td class="num"><span class="badge badge-hijau">{{ angka($d->jumlah_baik) }}</span></td>
                                <td class="num"><span class="badge {{ $d->jumlah_rusak > 0 ? 'badge-merah' : 'badge-abu' }}">{{ angka($d->jumlah_rusak) }}</span></td>
                                <td class="num">{{ rupiah($d->harga_beli) }}</td>
                                <td class="num strong">{{ rupiah($d->jumlah_faktur * $d->harga_beli) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5" class="text-right">Total Nilai Faktur</th>
                            <th class="num">{{ rupiah($totalFaktur) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Riwayat Proses</h2>
                    <p class="card-sub">Siapa mencatat dan memverifikasi penerimaan ini</p>
                </div>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item">
                        <strong>Dicatat oleh {{ $penerimaan->dibuatOleh->nama ?? 'Admin Gudang' }}</strong>
                        <span>{{ tanggal_id($penerimaan->tanggal, true) }}</span>
                        <p>Faktur {{ $penerimaan->no_faktur }} dari {{ $penerimaan->pemasok->nama ?? '-' }} berhasil dicatat.</p>
                    </div>
                    @if ($penerimaan->status_verifikasi !== 'menunggu')
                        <div class="timeline-item">
                            <strong>
                                {{ $penerimaan->status_verifikasi === 'disetujui' ? 'Disetujui' : 'Ditolak' }}
                                oleh {{ $penerimaan->diverifikasiOleh->nama ?? 'Pemilik' }}
                            </strong>
                            <span>{{ tanggal_id($penerimaan->diverifikasi_pada ?? $penerimaan->tanggal, true) }}</span>
                            <p>
                                @if ($penerimaan->status_verifikasi === 'disetujui')
                                    Stok bertambah {{ angka($totalBaik) }} unit baik; {{ angka($totalRusak) }} unit rusak dicatat sebagai kerugian.
                                @else
                                    Penerimaan ditolak; stok tidak berubah.
                                @endif
                            </p>
                        </div>
                    @else
                        <div class="timeline-item">
                            <strong>Menunggu verifikasi pemilik</strong>
                            <span>Belum diverifikasi</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="card mb-3">
            <div class="card-head">
                <div><h2 class="card-title">Ringkasan</h2></div>
            </div>
            <div class="card-body">
                <dl class="kv">
                    <dt>Pemasok</dt><dd>{{ $penerimaan->pemasok->nama ?? '-' }}</dd>
                    <dt>Tanggal faktur</dt><dd>{{ tanggal_id($penerimaan->tanggal) }}</dd>
                    <dt>Jumlah item</dt><dd>{{ $penerimaan->detail->count() }} jenis</dd>
                    <dt>Total baik</dt><dd>{{ angka($totalBaik) }} unit</dd>
                    <dt>Total rusak</dt><dd>{{ angka($totalRusak) }} unit</dd>
                    <dt>Status bayar</dt><dd>{{ $penerimaan->status_bayar === 'tunai' ? 'Tunai / Lunas' : 'Utang' }}</dd>
                    @if ($penerimaan->jatuh_tempo)
                        <dt>Jatuh tempo</dt><dd>{{ tanggal_id($penerimaan->jatuh_tempo) }}</dd>
                    @endif
                </dl>

                <div class="divider"></div>

                <div class="summary-row">
                    <span class="label">Total faktur</span>
                    <strong>{{ rupiah($totalFaktur) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Sudah dibayar</span>
                    <strong>{{ rupiah($penerimaan->totalDibayar()) }}</strong>
                </div>
                <div class="summary-row total">
                    <span class="label">Sisa utang</span>
                    <strong>{{ rupiah($penerimaan->sisaUtang()) }}</strong>
                </div>

                @if ($penerimaan->pembayaran->isNotEmpty())
                    <div class="divider"></div>
                    <div class="stat-label mb-1">Pembayaran tercatat</div>
                    @foreach ($penerimaan->pembayaran as $bayar)
                        <div class="summary-row">
                            <span class="label">{{ tanggal_id($bayar->tanggal) }} &middot; {{ ucfirst($bayar->metode) }}</span>
                            <strong>{{ rupiah($bayar->jumlah) }}</strong>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        @if ($bolehVerifikasi)
            <div class="card mb-3">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Verifikasi Pemilik</h2>
                        <p class="card-sub">Keputusan ini mengubah stok</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('penerimaan.verifikasi', $penerimaan) }}">
                        @csrf
                        <div class="field mb-1">
                            <label for="keputusan">Keputusan</label>
                            <select id="keputusan" name="keputusan" class="select" required>
                                <option value="setuju">Setujui &mdash; tambah stok barang baik</option>
                                <option value="tolak">Tolak &mdash; stok tidak berubah</option>
                            </select>
                        </div>
                        <div class="field mb-2">
                            <label for="alasan">Catatan / alasan (opsional)</label>
                            <textarea id="alasan" name="alasan" class="textarea" maxlength="255"
                                      placeholder="Contoh: barang sesuai faktur, kualitas baik"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" data-konfirmasi="Simpan keputusan verifikasi penerimaan ini?">
                            <x-icon name="shield" size="15"/> Simpan Keputusan
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <div class="note">
            <strong>Aturan stok.</strong><br>
            Stok jual hanya bertambah dari <strong>jumlah baik</strong>. Barang rusak tidak boleh dijual dan harus diputuskan
            pemilik: dikembalikan ke pemasok, dibuang, atau dijual murah. Semua keputusan tercatat pada jejak perubahan.
        </div>
    </div>
</div>
@endsection
