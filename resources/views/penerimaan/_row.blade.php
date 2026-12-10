@php
    $nilai = fn ($kunci, $default = '') => old("items.$index.$kunci", $item[$kunci] ?? $default);
@endphp
<div class="item-row" data-baris>
    <div class="field">
        <label>Barang</label>
        <select name="items[{{ $index }}][kode_barang]" class="select" required>
            <option value="">Pilih barang...</option>
            @foreach ($barang as $b)
                <option value="{{ $b->kode }}" data-harga="{{ (float) $b->harga_beli }}"
                    @selected((string) $nilai('kode_barang') === (string) $b->kode)>
                    {{ $b->kode }} &mdash; {{ $b->nama }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>Jumlah faktur</label>
        <input name="items[{{ $index }}][jumlah_faktur]" type="number" min="1" step="1" class="input qty-faktur"
               value="{{ $nilai('jumlah_faktur', 1) }}" required>
    </div>
    <div class="field">
        <label>Baik</label>
        <input name="items[{{ $index }}][jumlah_baik]" type="number" min="0" step="1" class="input qty-baik"
               value="{{ $nilai('jumlah_baik', 1) }}" required>
    </div>
    <div class="field">
        <label>Rusak</label>
        <input name="items[{{ $index }}][jumlah_rusak]" type="number" min="0" step="1" class="input qty-rusak"
               value="{{ $nilai('jumlah_rusak', 0) }}" required>
    </div>
    <div class="field">
        <label>Harga beli</label>
        <input name="items[{{ $index }}][harga_beli]" type="number" min="0" step="1" class="input harga"
               value="{{ $nilai('harga_beli', 0) }}" required>
    </div>
    <button type="button" class="remove-row" title="Hapus baris" aria-label="Hapus baris">
        <x-icon name="x" size="16"/>
    </button>
    <div class="field" style="grid-column: 1 / -1;">
        <label>Catatan barang (opsional)</label>
        <input name="items[{{ $index }}][catatan]" type="text" class="input" maxlength="255"
               value="{{ $nilai('catatan') }}" placeholder="Contoh: kemasan penyok, expired dekat, dsb.">
    </div>
</div>
