@extends('layouts.app')

@section('judul', $mode === 'create' ? 'Tambah Barang' : 'Ubah Barang')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Master Data</div>
        <h1>{{ $mode === 'create' ? 'Tambah Barang Baru' : 'Ubah Data Barang' }}</h1>
        <p>{{ $mode === 'create' ? 'Daftarkan barang baru ke katalog toko.' : 'Perubahan harga jual/beli otomatis dicatat pada jejak perubahan.' }}</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('barang.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Kembali</a>
    </div>
</div>

<form method="POST" action="{{ $mode === 'create' ? route('barang.store') : route('barang.update', $barang) }}">
    @csrf
    @if ($mode === 'edit')
        @method('PUT')
    @endif

    <div class="grid grid-2-1">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Informasi Barang</h2>
                    <p class="card-sub">Kode barang menjadi kunci unik dan tidak boleh sama.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="kode">Kode Barang <span style="color:var(--merah-600);">*</span></label>
                        <input id="kode" name="kode" type="text" class="input @error('kode') is-error @enderror"
                               value="{{ old('kode', $barang->kode) }}" placeholder="contoh: B006" maxlength="20" required>
                        @error('kode')<span class="error-text">{{ $message }}</span>@enderror
                        <span class="hint">Huruf, angka, tanda hubung, atau garis bawah.</span>
                    </div>

                    <div class="field">
                        <label for="nama">Nama Barang <span style="color:var(--merah-600);">*</span></label>
                        <input id="nama" name="nama" type="text" class="input @error('nama') is-error @enderror"
                               value="{{ old('nama', $barang->nama) }}" placeholder="contoh: Kopi Bubuk 250 g" maxlength="100" required>
                        @error('nama')<span class="error-text">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="kategori">Kategori <span style="color:var(--merah-600);">*</span></label>
                        <input id="kategori" name="kategori" type="text" list="daftar-kategori" class="input @error('kategori') is-error @enderror"
                               value="{{ old('kategori', $barang->kategori) }}" placeholder="contoh: Makanan" maxlength="50" required>
                        <datalist id="daftar-kategori">
                            @foreach (\App\Models\Barang::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori') as $kat)
                                <option value="{{ $kat }}"></option>
                            @endforeach
                        </datalist>
                        @error('kategori')<span class="error-text">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="satuan">Satuan <span style="color:var(--merah-600);">*</span></label>
                        <input id="satuan" name="satuan" type="text" class="input @error('satuan') is-error @enderror"
                               value="{{ old('satuan', $barang->satuan) }}" placeholder="contoh: pcs / botol / kg" maxlength="30" required>
                        @error('satuan')<span class="error-text">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="harga_beli">Harga Beli <span style="color:var(--merah-600);">*</span></label>
                        <input id="harga_beli" name="harga_beli" type="number" min="0" step="1" class="input @error('harga_beli') is-error @enderror"
                               value="{{ old('harga_beli', (float) $barang->harga_beli) }}" required>
                        @error('harga_beli')<span class="error-text">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="harga_jual">Harga Jual <span style="color:var(--merah-600);">*</span></label>
                        <input id="harga_jual" name="harga_jual" type="number" min="0" step="1" class="input @error('harga_jual') is-error @enderror"
                               value="{{ old('harga_jual', (float) $barang->harga_jual) }}" required>
                        @error('harga_jual')<span class="error-text">{{ $message }}</span>@enderror
                        <span class="hint">Tidak boleh lebih rendah dari harga beli.</span>
                    </div>

                    <div class="field">
                        <label for="stok">Stok Saat Ini <span style="color:var(--merah-600);">*</span></label>
                        <input id="stok" name="stok" type="number" min="0" step="1" class="input @error('stok') is-error @enderror"
                               value="{{ old('stok', $barang->stok) }}" {{ $mode === 'edit' ? 'readonly' : '' }} required>
                        @error('stok')<span class="error-text">{{ $message }}</span>@enderror
                        @if ($mode === 'edit')
                            <span class="hint">Gunakan menu Stok &amp; Low Stock untuk penyesuaian stok ber-audit.</span>
                        @endif
                    </div>

                    <div class="field">
                        <label for="stok_minimum">Stok Minimum <span style="color:var(--merah-600);">*</span></label>
                        <input id="stok_minimum" name="stok_minimum" type="number" min="0" step="1" class="input @error('stok_minimum') is-error @enderror"
                               value="{{ old('stok_minimum', $barang->stok_minimum) }}" required>
                        @error('stok_minimum')<span class="error-text">{{ $message }}</span>@enderror
                        <span class="hint">Batas peringatan stok menipis.</span>
                    </div>

                    @if ($mode === 'edit')
                        <div class="field full">
                            <label for="alasan_perubahan">Alasan Perubahan</label>
                            <textarea id="alasan_perubahan" name="alasan_perubahan" class="textarea" maxlength="255"
                                      placeholder="Contoh: penyesuaian harga dari pemasok">{{ old('alasan_perubahan') }}</textarea>
                            <span class="hint">Disarankan diisi agar jejak perubahan mudah ditelusuri.</span>
                        </div>
                    @endif
                </div>

                <div class="form-actions">
                    <a href="{{ route('barang.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" size="15"/> {{ $mode === 'create' ? 'Simpan Barang' : 'Simpan Perubahan' }}
                    </button>
                </div>
            </div>
        </div>

        <div>
            <div class="note mb-2">
                <strong>Kenapa barang tidak dihapus?</strong><br>
                Riwayat transaksi dan penerimaan harus tetap utuh. Menghapus barang akan merusak laporan. Gunakan tombol
                <strong>nonaktifkan</strong> pada daftar barang bila barang sudah tidak dijual.
            </div>
            <div class="note amber">
                <strong>Aturan harga.</strong><br>
                Harga jual normal tidak boleh di bawah harga beli. Bila pemilik ingin memberi harga khusus di bawah harga beli,
                gunakan menu <strong>Harga Khusus</strong> pada halaman detail barang agar tercatat dan disetujui.
            </div>
        </div>
    </div>
</form>
@endsection
