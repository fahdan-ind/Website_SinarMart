@extends('layouts.app')

@section('judul', 'Buat Pesanan')

@section('content')
@php
    $oldItems = old('items', []);
    $jumlahAwal = count($oldItems) > 0 ? count($oldItems) : 1;
    $dataStokMenipis = $stokMenipis->map(fn ($b) => [
        'kode' => $b->kode,
        'harga' => (float) $b->harga_beli,
        'jumlah' => max(1, ($b->stok_minimum * 2) - $b->stok),
    ])->values();
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Pengadaan</div>
        <h1>Buat Pesanan Restok</h1>
        <p>Pilih barang yang perlu direstok, lalu kirim pesanan ke pemasok.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('pesanan.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Kembali</a>
    </div>
</div>

<form method="POST" action="{{ route('pesanan.store') }}" id="form-pesanan">
    @csrf

    <div class="card mb-3">
        <div class="card-head">
            <div>
                <h2 class="card-title">Tujuan Pesanan</h2>
                <p class="card-sub">Pesanan dibuat sebagai draft dan belum dikirim otomatis.</p>
            </div>
        </div>
        <div class="card-body">
            <div class="form-grid">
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
                    <label for="catatan">Catatan untuk pemasok</label>
                    <input id="catatan" name="catatan" type="text" class="input" maxlength="255" value="{{ old('catatan') }}"
                           placeholder="Contoh: kirim paling lambat akhir minggu">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-head">
            <div>
                <h2 class="card-title">Barang yang Dipesan</h2>
                <p class="card-sub">Harga beli dapat disesuaikan dengan penawaran pemasok.</p>
            </div>
            <div class="flex gap-1">
                <button type="button" class="btn btn-amber btn-sm" id="isi-stok-menipis"><x-icon name="alert" size="14"/> Isi stok menipis</button>
                <button type="button" class="btn btn-light btn-sm" id="tambah-baris"><x-icon name="plus" size="14"/> Tambah baris</button>
            </div>
        </div>
        <div class="card-body">
            <div class="item-rows" id="item-rows">
                @if (count($oldItems) > 0)
                    @foreach ($oldItems as $i => $it)
                        @include('pesanan._row', ['index' => $i, 'item' => $it])
                    @endforeach
                @else
                    @include('pesanan._row', ['index' => 0, 'item' => null])
                @endif
            </div>

            <div class="summary-box mt-2" style="max-width:340px; margin-left:auto;">
                <div class="summary-row">
                    <span class="label">Estimasi nilai pesanan</span>
                    <strong id="total-pesanan">Rp 0</strong>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('pesanan.index') }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary"><x-icon name="check" size="15"/> Simpan sebagai Draft</button>
            </div>
        </div>
    </div>
</form>

<template id="baris-template">
    @include('pesanan._row', ['index' => '__INDEX__', 'item' => null])
</template>
@endsection

@push('scripts')
<script type="application/json" id="data-stok-menipis">{!! json_encode($dataStokMenipis) !!}</script>
<script>
(function () {
    var counter = {{ $jumlahAwal }};
    var rows = document.getElementById('item-rows');
    var template = document.getElementById('baris-template');
    var stokMenipis = JSON.parse(document.getElementById('data-stok-menipis').textContent || '[]');

    function rupiah(nilai) {
        return 'Rp ' + Math.round(nilai).toLocaleString('id-ID');
    }

    function hitungTotal() {
        var total = 0;
        rows.querySelectorAll('[data-baris]').forEach(function (row) {
            total += parseFloat(row.querySelector('.qty').value || 0) * parseFloat(row.querySelector('.harga').value || 0);
        });
        document.getElementById('total-pesanan').textContent = rupiah(total);
    }

    function pasangBaris(row) {
        row.querySelector('.qty').addEventListener('input', hitungTotal);
        row.querySelector('.harga').addEventListener('input', hitungTotal);
        row.querySelector('select[name$="[kode_barang]"]').addEventListener('change', function () {
            var opsi = this.options[this.selectedIndex];
            var harga = row.querySelector('.harga');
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
        var wrapper = document.createElement('div');
        wrapper.innerHTML = template.innerHTML.replace(/__INDEX__/g, counter).trim();
        rows.appendChild(wrapper.firstElementChild);
        pasangBaris(wrapper.firstElementChild);
        hitungTotal();
    });

    document.getElementById('isi-stok-menipis').addEventListener('click', function () {
        if (!stokMenipis.length) {
            alert('Tidak ada barang dengan stok menipis.');
            return;
        }

        rows.innerHTML = '';
        counter = -1;
        stokMenipis.forEach(function (item) {
            counter++;
            var wrapper = document.createElement('div');
            wrapper.innerHTML = template.innerHTML.replace(/__INDEX__/g, counter).trim();
            var row = wrapper.firstElementChild;
            rows.appendChild(row);
            row.querySelector('select[name$="[kode_barang]"]').value = item.kode;
            row.querySelector('.qty').value = item.jumlah;
            row.querySelector('.harga').value = item.harga;
            pasangBaris(row);
        });
        hitungTotal();
    });

    hitungTotal();
})();
</script>
@endpush
