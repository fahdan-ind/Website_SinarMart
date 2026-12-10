@php
    $nilai = fn ($kunci, $default = '') => old("items.$index.$kunci", $item[$kunci] ?? $default);
@endphp
<div class="item-row" data-baris style="grid-template-columns: minmax(180px, 2fr) 100px 150px 40px;">
    <div class="field">
        <label>Barang</label>
        <select name="items[{{ $index }}][kode_barang]" class="select" required>
            <option value="">Pilih barang...</option>
            @foreach ($barang as $b)
                <option value="{{ $b->kode }}" data-harga="{{ (float) $b->harga_beli }}" data-stok="{{ $b->stok }}" data-min="{{ $b->stok_minimum }}"
                    @selected((string) $nilai('kode_barang') === (string) $b->kode)>
                    {{ $b->kode }} &mdash; {{ $b->nama }} (stok {{ $b->stok }})
                </option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>Jumlah</label>
        <input name="items[{{ $index }}][jumlah]" type="number" min="1" step="1" class="input qty" value="{{ $nilai('jumlah', 1) }}" required>
    </div>
    <div class="field">
        <label>Harga beli</label>
        <input name="items[{{ $index }}][harga_beli]" type="number" min="0" step="1" class="input harga" value="{{ $nilai('harga_beli', 0) }}" required>
    </div>
    <button type="button" class="remove-row" title="Hapus baris" aria-label="Hapus baris">
        <x-icon name="x" size="16"/>
    </button>
</div>
