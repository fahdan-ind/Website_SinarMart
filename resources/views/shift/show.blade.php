@extends('layouts.app')

@section('judul', 'Rekap Shift #'.$shift->id)

@section('content')
@php
    $totalSemua = $totalTunai + $totalQris + $totalTransfer;
    $selisihTersimpan = $shift->selisih !== null ? (float) $shift->selisih : null;
    $bolehTutup = $shift->isTerbuka()
        && (auth()->user()->peran === 'pemilik' || $shift->kasir_id === auth()->id());
@endphp

<div class="page-head no-print">
    <div>
        <div class="eyebrow">Rekap Shift</div>
        <h1>Shift #{{ $shift->id }} &mdash; {{ $shift->kasir->nama ?? 'Kasir' }}</h1>
        <p>
            <span class="badge {{ $shift->isTerbuka() ? 'badge-hijau' : 'badge-abu' }}">{{ $shift->isTerbuka() ? 'Shift terbuka' : 'Shift tertutup' }}</span>
            @if ($shift->terkunci)
                <span class="badge badge-ungu"><x-icon name="lock" size="11"/> Terkunci</span>
            @endif
            <span class="muted">{{ tanggal_id($shift->waktu_buka, true) }}</span>
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('shift.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Daftar Shift</a>
        <button type="button" class="btn btn-light" onclick="window.print()"><x-icon name="printer" size="15"/> Cetak</button>
    </div>
</div>

@if ($pendingOutbox > 0)
    <div class="alert alert-amber no-print">
        <x-icon name="alert" size="17"/>
        <div>Ada {{ $pendingOutbox }} transaksi pada shift ini yang belum terkirim ke outbox. Periksa koneksi sebelum menutup shift.</div>
    </div>
@endif

<div class="grid grid-4 mb-3">
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="cart"/></div></div>
        <div class="stat-label">Transaksi Lunas</div>
        <div class="stat-value">{{ angka($jumlahTransaksi) }}</div>
        <div class="stat-note">Selama shift berlangsung</div>
    </div>
    <div class="stat biru">
        <div class="stat-top"><div class="stat-icon"><x-icon name="money"/></div></div>
        <div class="stat-label">Total Penjualan</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($totalSemua) }}</div>
        <div class="stat-note">Tunai + QRIS + transfer</div>
    </div>
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="wallet"/></div></div>
        <div class="stat-label">Uang Seharusnya</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($uangSeharusnya) }}</div>
        <div class="stat-note">Modal awal + penjualan tunai</div>
    </div>
    <div class="stat {{ $selisihTersimpan !== null && $selisihTersimpan < 0 ? 'merah' : '' }}">
        <div class="stat-top"><div class="stat-icon"><x-icon name="clock"/></div></div>
        <div class="stat-label">Selisih Kas</div>
        <div class="stat-value" style="font-size:20px;">
            {{ $selisihTersimpan !== null ? rupiah($selisihTersimpan) : 'Belum dihitung' }}
        </div>
        <div class="stat-note">{{ $selisihTersimpan !== null ? 'Fisik dikurangi seharusnya' : 'Isi uang fisik saat menutup' }}</div>
    </div>
</div>

<div class="detail-grid">
    <div>
        <div class="card mb-3">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Rekap Penjualan per Metode</h2>
                    <p class="card-sub">Hanya transaksi berstatus lunas yang dihitung</p>
                </div>
            </div>
            <div class="card-body">
                <div class="summary-row">
                    <span class="label">Tunai</span>
                    <strong>{{ rupiah($totalTunai) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">QRIS</span>
                    <strong>{{ rupiah($totalQris) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Transfer</span>
                    <strong>{{ rupiah($totalTransfer) }}</strong>
                </div>
                <div class="summary-row total">
                    <span class="label">Total penjualan</span>
                    <strong>{{ rupiah($totalSemua) }}</strong>
                </div>

                <div class="divider"></div>

                <div class="summary-row">
                    <span class="label">Modal awal laci</span>
                    <strong>{{ rupiah($shift->modal_awal) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">+ Penjualan tunai</span>
                    <strong>{{ rupiah($totalTunai) }}</strong>
                </div>
                <div class="summary-row">
                    <span class="label">= Uang seharusnya</span>
                    <strong>{{ rupiah($uangSeharusnya) }}</strong>
                </div>
                @if ($shift->uang_fisik !== null)
                    <div class="summary-row">
                        <span class="label">Uang fisik dihitung</span>
                        <strong>{{ rupiah($shift->uang_fisik) }}</strong>
                    </div>
                    <div class="summary-row total">
                        <span class="label">Selisih</span>
                        <strong style="color: {{ (float) $shift->selisih < 0 ? 'var(--merah-600)' : 'var(--hijau-600)' }};">
                            {{ rupiah($shift->selisih) }}
                        </strong>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Transaksi pada Shift Ini</h2>
                    <p class="card-sub">{{ $shift->transaksi->count() }} transaksi tercatat</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>No. Transaksi</th><th>Waktu</th><th>Metode</th><th class="num">Total</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($shift->transaksi as $trx)
                            <tr>
                                <td><a href="{{ route('transaksi.show', $trx) }}" class="cell-title">{{ $trx->no_transaksi }}</a></td>
                                <td>{{ tanggal_id($trx->waktu, true) }}</td>
                                <td><span class="chip">{{ strtoupper($trx->metode) }}</span></td>
                                <td class="num strong">{{ rupiah($trx->total) }}</td>
                                <td><span class="badge {{ badge_status_transaksi($trx->status) }}">{{ $trx->status === 'diduga_duplikat' ? 'Diduga Duplikat' : ucfirst($trx->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty">Belum ada transaksi pada shift ini.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        @if ($bolehTutup)
            <div class="card mb-3 no-print">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Tutup Shift</h2>
                        <p class="card-sub">Hitung uang fisik di laci sebelum menyimpan</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('shift.tutup', $shift) }}">
                        @csrf
                        <div class="field mb-1">
                            <label for="uang_fisik">Uang Fisik di Laci (Rp) <span style="color:var(--merah-600);">*</span></label>
                            <input id="uang_fisik" name="uang_fisik" type="number" min="0" step="1"
                                   class="input @error('uang_fisik') is-error @enderror"
                                   value="{{ old('uang_fisik') }}" placeholder="Hitung seluruh uang tunai" required>
                            @error('uang_fisik')<span class="error-text">{{ $message }}</span>@enderror
                        </div>

                        <div class="summary-box mb-2">
                            <div class="summary-row">
                                <span class="label">Uang seharusnya</span>
                                <strong>{{ rupiah($uangSeharusnya) }}</strong>
                            </div>
                            <div class="summary-row total">
                                <span class="label">Perkiraan selisih</span>
                                <strong id="pratinjau-selisih">Rp 0</strong>
                            </div>
                        </div>

                        <div class="field mb-2">
                            <label for="catatan_klarifikasi">Catatan klarifikasi</label>
                            <textarea id="catatan_klarifikasi" name="catatan_klarifikasi" class="textarea" maxlength="1000"
                                      placeholder="Wajib dijelaskan bila ada selisih, contoh: uang kembalian kurang Rp 5.000">{{ old('catatan_klarifikasi') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block"
                                data-konfirmasi="Tutup shift ini? Rekap akan dikunci dan tidak dapat diubah.">
                            <x-icon name="lock" size="15"/> Tutup &amp; Kunci Shift
                        </button>
                    </form>
                </div>
            </div>
        @endif

        @if ($shift->waktu_tutup)
            <div class="card mb-3">
                <div class="card-head"><div><h2 class="card-title">Penutupan Shift</h2></div></div>
                <div class="card-body">
                    <dl class="kv">
                        <dt>Waktu tutup</dt><dd>{{ tanggal_id($shift->waktu_tutup, true) }}</dd>
                        <dt>Uang fisik</dt><dd>{{ rupiah($shift->uang_fisik) }}</dd>
                        <dt>Selisih</dt>
                        <dd style="color: {{ (float) $shift->selisih < 0 ? 'var(--merah-600)' : 'var(--hijau-600)' }};">
                            {{ rupiah($shift->selisih) }}
                        </dd>
                        <dt>Status</dt>
                        <dd><span class="badge {{ $shift->terkunci ? 'badge-ungu' : 'badge-amber' }}">{{ $shift->terkunci ? 'Terkunci' : 'Belum terkunci' }}</span></dd>
                    </dl>
                    @if ($shift->catatan_klarifikasi)
                        <div class="divider"></div>
                        <div class="stat-label mb-1">Catatan klarifikasi</div>
                        <p class="mb-0" style="font-size:12.5px;">{{ $shift->catatan_klarifikasi }}</p>
                    @endif
                </div>
            </div>
        @endif

        <div class="note no-print">
            <strong>Rekap terkunci.</strong><br>
            Setelah ditutup, shift tidak dapat diubah lagi. Selisih kas dan catatan klarifikasi menjadi bukti audit
            pertanggungjawaban kasir.
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var input = document.getElementById('uang_fisik');
    var pratinjau = document.getElementById('pratinjau-selisih');
    if (!input || !pratinjau) return;

    var seharusnya = {{ (float) $uangSeharusnya }};

    function perbarui() {
        var fisik = parseFloat(input.value || 0);
        var selisih = fisik - seharusnya;
        pratinjau.textContent = 'Rp ' + Math.round(selisih).toLocaleString('id-ID');
        pratinjau.style.color = selisih < 0 ? 'var(--merah-600)' : 'var(--hijau-600)';
    }

    input.addEventListener('input', perbarui);
    perbarui();
})();
</script>
@endpush
