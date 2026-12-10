@extends('layouts.app')

@section('judul', 'Ajukan Retur')

@section('content')
@php
    $selectedNo = old('no_transaksi', $transaksiTerpilih->no_transaksi ?? '');
    $dataTransaksi = $transaksi->mapWithKeys(fn ($t) => [
        $t->no_transaksi => [
            'id' => $t->id,
            'items' => $t->detail->map(fn ($d) => [
                'kode' => $d->kode_barang,
                'nama' => $d->barang->nama ?? $d->kode_barang,
                'jumlah' => (int) $d->jumlah,
                'harga' => (float) $d->harga_satuan,
            ])->values(),
        ],
    ]);
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Penjualan</div>
        <h1>Ajukan Retur Barang</h1>
        <p>Pilih transaksi asal, tentukan barang dan jumlah yang dikembalikan, lalu ajukan untuk disetujui pemilik.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('retur.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Kembali</a>
    </div>
</div>

<form method="POST" action="{{ route('retur.store') }}">
    @csrf

    <div class="grid grid-2-1">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Data Retur</h2>
                    <p class="card-sub">Transaksi yang ditampilkan adalah transaksi lunas dua hari terakhir.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field full">
                        <label for="no_transaksi">Transaksi Asal <span style="color:var(--merah-600);">*</span></label>
                        <select id="no_transaksi" name="no_transaksi" class="select @error('no_transaksi') is-error @enderror" required>
                            <option value="">Pilih transaksi...</option>
                            @foreach ($transaksi as $t)
                                <option value="{{ $t->no_transaksi }}" @selected($selectedNo === $t->no_transaksi)>
                                    {{ $t->no_transaksi }} &middot; {{ tanggal_id($t->waktu) }} &middot; {{ rupiah($t->total) }}
                                </option>
                            @endforeach
                        </select>
                        @error('no_transaksi')<span class="error-text">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="kode_barang">Barang <span style="color:var(--merah-600);">*</span></label>
                        <select id="kode_barang" name="kode_barang" class="select @error('kode_barang') is-error @enderror" required>
                            <option value="">Pilih barang...</option>
                            @if (old('kode_barang'))
                                @php $b = $barang->firstWhere('kode', old('kode_barang')); @endphp
                                @if ($b)
                                    <option value="{{ $b->kode }}" selected>{{ $b->kode }} &mdash; {{ $b->nama }}</option>
                                @endif
                            @endif
                        </select>
                        @error('kode_barang')<span class="error-text">{{ $message }}</span>@enderror
                        <span class="hint">Daftar barang mengikuti transaksi yang dipilih.</span>
                    </div>

                    <div class="field">
                        <label for="jumlah">Jumlah Diretur <span style="color:var(--merah-600);">*</span></label>
                        <input id="jumlah" name="jumlah" type="number" min="1" step="1" class="input @error('jumlah') is-error @enderror"
                               value="{{ old('jumlah', 1) }}" required>
                        @error('jumlah')<span class="error-text">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="tindakan">Tindakan ke Pelanggan <span style="color:var(--merah-600);">*</span></label>
                        <select id="tindakan" name="tindakan" class="select" required>
                            <option value="uang_kembali" @selected(old('tindakan') === 'uang_kembali')>Uang kembali</option>
                            <option value="tukar_barang" @selected(old('tindakan') === 'tukar_barang')>Tukar barang</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="layak_jual">Kondisi Barang <span style="color:var(--merah-600);">*</span></label>
                        <select id="layak_jual" name="layak_jual" class="select" required>
                            <option value="1" @selected(old('layak_jual', '1') === '1')>Layak dijual kembali</option>
                            <option value="0" @selected(old('layak_jual') === '0')>Tidak layak jual (rusak)</option>
                        </select>
                        <span class="hint">Barang tidak layak jual masuk ke stok rusak, bukan stok jual.</span>
                    </div>

                    <div class="field full">
                        <label for="alasan">Alasan Retur <span style="color:var(--merah-600);">*</span></label>
                        <textarea id="alasan" name="alasan" class="textarea @error('alasan') is-error @enderror" minlength="5" maxlength="255"
                                  placeholder="Contoh: kemasan bocor, produk kedaluwarsa, salah input" required>{{ old('alasan') }}</textarea>
                        @error('alasan')<span class="error-text">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="form-actions">
                    <a href="{{ route('retur.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary"><x-icon name="check" size="15"/> Ajukan Retur</button>
                </div>
            </div>
        </div>

        <div>
            <div class="note mb-2">
                <strong>Alur persetujuan.</strong><br>
                Retur berstatus <strong>menunggu</strong> dan belum mengubah stok. Setelah pemilik menyetujui:
                barang layak jual menambah stok, barang rusak menambah stok rusak dan dicatat sebagai kerugian.
            </div>
            <div class="note amber">
                <strong>Kembalikan uang atau tukar barang?</strong><br>
                Pilih tindakan yang disepakati dengan pelanggan agar riwayat retur sesuai kejadian sebenarnya.
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script type="application/json" id="data-transaksi">@json($dataTransaksi)</script>
<script>
(function () {
    var data = JSON.parse(document.getElementById('data-transaksi').textContent || '{}');
    var pilihTransaksi = document.getElementById('no_transaksi');
    var pilihBarang = document.getElementById('kode_barang');

    function isiBarang() {
        var transaksi = data[pilihTransaksi.value];
        var terpilih = pilihBarang.value;
        pilihBarang.innerHTML = '<option value="">Pilih barang...</option>';

        if (!transaksi) return;

        transaksi.items.forEach(function (item) {
            var opsi = document.createElement('option');
            opsi.value = item.kode;
            opsi.textContent = item.kode + ' — ' + item.nama + ' (dibeli ' + item.jumlah + 'x, ' + item.harga.toLocaleString('id-ID') + ')';
            opsi.dataset.maks = item.jumlah;
            if (item.kode === terpilih) opsi.selected = true;
            pilihBarang.appendChild(opsi);
        });
    }

    pilihTransaksi.addEventListener('change', isiBarang);
    isiBarang();
})();
</script>
@endpush
