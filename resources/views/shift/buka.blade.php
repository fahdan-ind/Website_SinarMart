@extends('layouts.app')

@section('judul', 'Buka Shift')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Kasir</div>
        <h1>Buka Shift Baru</h1>
        <p>Hitung dan masukkan modal awal laci sebelum mulai melayani pelanggan.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('shift.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Kembali</a>
    </div>
</div>

@if ($terbuka)
    <div class="alert alert-amber">
        <x-icon name="alert" size="17"/>
        <div>
            Anda masih memiliki shift terbuka <strong>#{{ $terbuka->id }}</strong> yang dibuka
            {{ tanggal_id($terbuka->waktu_buka, true) }}. Tutup shift tersebut sebelum membuka shift baru.
            <a href="{{ route('shift.show', $terbuka) }}">Buka rekap shift</a>.
        </div>
    </div>
@endif

<div class="grid grid-2-1">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Modal Awal Laci</h2>
                <p class="card-sub">Uang tunai yang disiapkan untuk kembalian</p>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('shift.buka.store') }}">
                @csrf
                <div class="field mb-2">
                    <label for="modal_awal">Modal Awal (Rp) <span style="color:var(--merah-600);">*</span></label>
                    <input id="modal_awal" name="modal_awal" type="number" min="0" step="1"
                           class="input @error('modal_awal') is-error @enderror"
                           value="{{ old('modal_awal', 200000) }}" required {{ $terbuka ? 'disabled' : '' }}>
                    @error('modal_awal')<span class="error-text">{{ $message }}</span>@enderror
                    <span class="hint">Contoh: Rp 200.000 untuk pecahan kecil.</span>
                </div>

                <div class="field mb-2">
                    <label for="catatan">Catatan (opsional)</label>
                    <textarea id="catatan" name="catatan" class="textarea" maxlength="255"
                              placeholder="Contoh: serah terima laci dari kasir sebelumnya">{{ old('catatan') }}</textarea>
                </div>

                <div class="form-actions">
                    <a href="{{ route('shift.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary" {{ $terbuka ? 'disabled' : '' }}>
                        <x-icon name="unlock" size="15"/> Buka Shift
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div>
        <div class="note mb-2">
            <strong>Aturan satu shift.</strong><br>
            Sistem menolak pembukaan shift kedua untuk kasir yang sama. Tutup shift lama terlebih dahulu agar
            perhitungan kas tidak tercampur.
        </div>
        <div class="note amber">
            <strong>Setelah shift dibuka.</strong><br>
            Semua transaksi tunai, QRIS, dan transfer pada shift ini akan dihitung otomatis saat penutupan.
            Uang seharusnya = modal awal + total penjualan tunai.
        </div>
    </div>
</div>
@endsection
