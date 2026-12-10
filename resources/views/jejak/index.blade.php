@extends('layouts.app')

@section('judul', 'Jejak Perubahan')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Audit</div>
        <h1>Jejak Perubahan</h1>
        <p>Catatan siapa mengubah apa, kapan, dan mengapa. Data audit tidak dapat dihapus dari aplikasi.</p>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('jejak.index') }}" class="filter-bar">
        <div class="field grow">
            <label for="q">Cari isi catatan</label>
            <input id="q" name="q" type="search" class="input" value="{{ request('q') }}" placeholder="Kode barang, nomor transaksi, alasan...">
        </div>
        <div class="field">
            <label for="tabel">Tabel</label>
            <select id="tabel" name="tabel" class="select">
                <option value="">Semua tabel</option>
                @foreach ($tabel as $t)
                    <option value="{{ $t }}" @selected(request('tabel') === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="pengguna_id">Pengguna</label>
            <select id="pengguna_id" name="pengguna_id" class="select">
                <option value="">Semua pengguna</option>
                @foreach ($pengguna as $p)
                    <option value="{{ $p->id }}" @selected((string) request('pengguna_id') === (string) $p->id)>{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="aksi">Aksi mengandung</label>
            <input id="aksi" name="aksi" type="text" class="input" value="{{ request('aksi') }}" placeholder="contoh: UBAH">
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="filter" size="15"/> Filter</button>
        <a href="{{ route('jejak.index') }}" class="btn btn-light">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Tabel</th>
                    <th>Aksi</th>
                    <th>Nilai Lama</th>
                    <th>Nilai Baru</th>
                    <th class="wrap">Alasan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jejak as $catatan)
                    <tr>
                        <td style="white-space:nowrap;">{{ tanggal_id($catatan->waktu, true) }}</td>
                        <td>{{ $catatan->pengguna->nama ?? 'Sistem' }}</td>
                        <td><span class="chip">{{ $catatan->tabel }}</span></td>
                        <td><span class="badge badge-biru">{{ $catatan->aksi }}</span></td>
                        <td class="wrap" style="font-size:11.5px; color:var(--tinta-70);">{{ $catatan->nilai_lama ?: '-' }}</td>
                        <td class="wrap" style="font-size:11.5px;">{{ $catatan->nilai_baru ?: '-' }}</td>
                        <td class="wrap" style="font-size:11.5px;">{{ $catatan->alasan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <x-icon name="history" size="30"/>
                                <strong>Belum ada catatan</strong>
                                Jejak perubahan muncul setelah ada aksi yang diaudit.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $jejak->links('partials.pagination') }}
</div>
@endsection
