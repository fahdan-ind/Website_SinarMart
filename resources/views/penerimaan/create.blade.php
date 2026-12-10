@extends('layouts.app')

@section('judul', 'Catat Penerimaan')

@section('content')
@php
    $oldItems = old('items', []);
    $jumlahAwal = count($oldItems) > 0 ? count($oldItems) : 1;
    $dataPesanan = $pesanan->mapWithKeys(fn ($po) => [
        $po->id => [
            'pemasok_id' => $po->pemasok_id,
            'items' => $po->detail->map(fn ($d) => [
                'kode' => $d->kode_barang,
                'jumlah' => (int) $d->jumlah,
                'harga_beli' => (float) $d->harga_beli,
            ])->values(),
        ],
    ]);
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Pengadaan</div>
        <h1>Catat Penerimaan Barang</h1>
        <p>Isi faktur dan jumlah barang yang datang. Stok jual baru bertambah setelah pemilik memverifikasi.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('penerimaan.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Kembali</a>
    </div>
</div>

<form method="POST" action="{{ route('penerimaan.store') }}" id="form-penerimaan">
    @csrf

    <div class="card mb-3">
        <div class="card-head">
            <div>
                <h2 class="card-title">Informasi Faktur</h2>
                <p class="card-sub">Nomor faktur harus unik agar tidak terjadi pencatatan ganda.</p>
            </div>
            <span class="badge badge-amber">Menunggu verifikasi pemilik</span>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field">
                    <label for="no_faktur">Nomor Faktur <span style="color:var(--merah-600);">*</span></label>
                    <input id="no_faktur" name="no_faktur" type="text" class="input @error('no_faktur') is-error @enderror"
                           value="{{ old('no_faktur') }}" placeholder="contoh: FK-2026-0012" maxlength="50" required>
                    @error('no_faktur')<span class="error-text">{{ $message }}</span>@enderror
                </div>

                <div class="field">
                    <label for="pemasok_id">Pemasok <span style="color:var(--merah-600);">*</span></label>
                    <select id="pemasok_id" name="pemasok_id" class="select @error('pemasok_id') is-error @enderror" required>
                        <option value="">Pilih pemasok...</option>
                        @foreach ($pemasok as $p)
                            <option value="{{ $p->id }}" @selected((string) old('pemasok_id') === (string) $p->id)>{{ $p->nama }}</option>
                        @endforeach
                    </select>
                    @error('pemasok_id')<span class="error-text">{{ $message }}</span>@enderror
                </div>

                <div class="field">
                    <label for="pesanan_id">Tautkan ke Pesanan (opsional)</label>
                    <select id="pesanan_id" name="pesanan_id" class="select">
                        <option value="">Tanpa pesanan</option>
                        @foreach ($pesanan as $po)
                            <option value="{{ $po->id }}" @selected((string) old('pesanan_id') === (string) $po->id)>
                                {{ $po->no_pesanan }} &middot; {{ $po->pemasok->nama ?? '-' }} &middot; {{ $po->labelStatus() }}
                            </option>
                        @endforeach
                    </select>
                    <span class="hint">Pilih pesanan untuk mengisi barang secara otomatis.</span>
                </div>

                <div class="field">
                    <label for="status_bayar">Status Pembayaran <span style="color:var(--merah-600);">*</span></label>
                    <select id="status_bayar" name="status_bayar" class="select" required>
                        <option value="tunai" @selected(old('status_bayar', 'tunai') === 'tunai')>Tunai (langsung lunas)</option>
                        <option value="utang" @selected(old('status_bayar') === 'utang')>Utang (jatuh tempo)</option>
                    </select>
                </div>

                <div class="field" id="field-jatuh-tempo" style="display:none;">
                    <label for="jatuh_tempo">Jatuh Tempo</label>
                    <input id="jatuh_tempo" name="jatuh_tempo" type="date" class="input @error('jatuh_tempo') is-error @enderror"
                           value="{{ old('jatuh_tempo') }}">
                    @error('jatuh_tempo')<span class="error-text">{{ $message }}</span>@enderror
                    <span class="hint">Wajib diisi untuk pembelian utang.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-head">
            <div>
                <h2 class="card-title">Rincian Barang</h2>
                <p class="card-sub">Jumlah baik + jumlah rusak harus sama dengan jumlah faktur.</p>
            </div>
            <button type="button" class="btn btn-light btn-sm" id="tambah-baris"><x-icon name="plus" size="14"/> Tambah baris</button>
        </div>
        <div class="card-body">
            <div class="item-rows" id="item-rows">
                @if (count($oldItems) > 0)
                    @foreach ($oldItems as $i => $it)
                        @include('penerimaan._row', ['index' => $i, 'item' => $it])
                    @endforeach
                @else
                    @include('penerimaan._row', ['index' => 0, 'item' => null])
                @endif
            </div>

            <div class="summary-box mt-2" style="max-width:340px; margin-left:auto;">
                <div class="summary-row">
                    <span class="label">Total nilai faktur</span>
                    <strong id="total-faktur">Rp 0</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Jumlah baris</span>
                    <strong id="jumlah-baris">{{ $jumlahAwal }}</strong>
                </div>
            </div>

            <div class="note amber mt-2">
                <strong>Perhatian:</strong> hanya <strong>jumlah baik</strong> yang menambah stok jual saat diverifikasi.
                Jumlah rusak dicatat sebagai stok rusak/kerugian dan diputuskan pemilik (dikembalikan, dibuang, atau dijual murah).
            </div>

            <div class="form-actions">
                <a href="{{ route('penerimaan.index') }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary"><x-icon name="check" size="15"/> Simpan Penerimaan</button>
            </div>
        </div>
    </div>
</form>

<template id="baris-template">
    @include('penerimaan._row', ['index' => '__INDEX__', 'item' => null])
</template>
@endsection

@push('scripts')
<script type="application/json" id="data-pesanan">@json($dataPesanan)</script>
<script>
(function () {
    var counter = {{ $jumlahAwal }};
    var rows = document.getElementById('item-rows');
    var template = document.getElementById('baris-template');
    var dataPesanan = JSON.parse(document.getElementById('data-pesanan').textContent || '{}');

    function rupiah(nilai) {
        return 'Rp ' + Math.round(nilai).toLocaleString('id-ID');
    }

    function hitungTotal() {
        var total = 0;
        var jumlah = 0;
        rows.querySelectorAll('[data-baris]').forEach(function (row) {
            var faktur = parseFloat(row.querySelector('.qty-faktur').value || 0);
            var harga = parseFloat(row.querySelector('.harga').value || 0);
            total += faktur * harga;
            jumlah++;
        });
        document.getElementById('total-faktur').textContent = rupiah(total);
        document.getElementById('jumlah-baris').textContent = jumlah;
    }

    function pasangBaris(row) {
        var faktur = row.querySelector('.qty-faktur');
        var baik = row.querySelector('.qty-baik');
        var rusak = row.querySelector('.qty-rusak');
        var harga = row.querySelector('.harga');
        var barang = row.querySelector('select[name$="[kode_barang]"]');

        function sinkronBaik() {
            var f = parseInt(faktur.value || 0, 10);
            var r = parseInt(rusak.value || 0, 10);
            baik.value = Math.max(0, f - r);
            hitungTotal();
        }

        faktur.addEventListener('input', sinkronBaik);
        rusak.addEventListener('input', sinkronBaik);
        harga.addEventListener('input', hitungTotal);
        barang.addEventListener('change', function () {
            var opsi = barang.options[barang.selectedIndex];
            if (opsi && opsi.dataset.harga && (!harga.value || parseFloat(harga.value) === 0)) {
                harga.value = opsi.dataset.harga;
                hitungTotal();
            }
        });

        row.querySelector('.remove-row').addEventListener('click', function () {
            if (rows.querySelectorAll('[data-baris]').length > 1) {
                row.remove();
                hitungTotal();
            }
        });
    }

    rows.querySelectorAll('[data-baris]').forEach(pasangBaris);

    document.getElementById('tambah-baris').addEventListener('click', function () {
        counter++;
        var html = template.innerHTML.replace(/__INDEX__/g, counter);
        var wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        var row = wrapper.firstElementChild;
        rows.appendChild(row);
        pasangBaris(row);
        hitungTotal();
    });

    var statusBayar = document.getElementById('status_bayar');
    var fieldJatuhTempo = document.getElementById('field-jatuh-tempo');
    function aturJatuhTempo() {
        fieldJatuhTempo.style.display = statusBayar.value === 'utang' ? '' : 'none';
    }
    statusBayar.addEventListener('change', aturJatuhTempo);
    aturJatuhTempo();

    document.getElementById('pesanan_id').addEventListener('change', function () {
        var data = dataPesanan[this.value];
        rows.innerHTML = '';
        counter = -1;

        if (!data) {
            counter = 0;
            var kosong = template.innerHTML.replace(/__INDEX__/g, 0);
            var w = document.createElement('div');
            w.innerHTML = kosong.trim();
            rows.appendChild(w.firstElementChild);
            pasangBaris(rows.firstElementChild);
            hitungTotal();
            return;
        }

        document.getElementById('pemasok_id').value = data.pemasok_id;

        data.items.forEach(function (item) {
            counter++;
            var html = template.innerHTML.replace(/__INDEX__/g, counter);
            var wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            var row = wrapper.firstElementChild;
            rows.appendChild(row);

            var pilih = row.querySelector('select[name$="[kode_barang]"]');
            pilih.value = item.kode;
            row.querySelector('.qty-faktur').value = item.jumlah;
            row.querySelector('.qty-baik').value = item.jumlah;
            row.querySelector('.qty-rusak').value = 0;
            row.querySelector('.harga').value = item.harga_beli;
            pasangBaris(row);
        });

        hitungTotal();
    });

    hitungTotal();
})();
</script>
@endpush
