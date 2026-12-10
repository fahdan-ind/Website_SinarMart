@extends('layouts.app')

@section('judul', 'Shift Kasir')

@section('content')
@php $adalahKasir = auth()->user()->isKasir(); @endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Kasir</div>
        <h1>Shift Kasir</h1>
        <p>Setiap kasir hanya boleh memiliki satu shift terbuka. Shift yang ditutup akan terkunci dan tidak dapat diubah.</p>
    </div>
    <div class="page-actions">
        @if ($adalahKasir)
            <a href="{{ route('shift.buka') }}" class="btn btn-primary"><x-icon name="unlock" size="15"/> Buka Shift</a>
        @endif
    </div>
</div>

<div class="grid grid-3 mb-3">
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="unlock"/></div></div>
        <div class="stat-label">Shift Terbuka</div>
        <div class="stat-value">{{ angka($ringkasan['terbuka']) }}</div>
        <div class="stat-note">Sedang berjalan</div>
    </div>
    <div class="stat biru">
        <div class="stat-top"><div class="stat-icon"><x-icon name="lock"/></div></div>
        <div class="stat-label">Shift Tertutup</div>
        <div class="stat-value">{{ angka($ringkasan['tertutup']) }}</div>
        <div class="stat-note">Sudah dikunci</div>
    </div>
    <div class="stat {{ $ringkasan['selisih'] < 0 ? 'merah' : '' }}">
        <div class="stat-top"><div class="stat-icon"><x-icon name="money"/></div></div>
        <div class="stat-label">Akumulasi Selisih</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['selisih']) }}</div>
        <div class="stat-note">Fisik dikurangi seharusnya</div>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('shift.index') }}" class="filter-bar">
        <div class="field">
            <label for="status">Status shift</label>
            <select id="status" name="status" class="select">
                <option value="">Semua shift</option>
                <option value="terbuka" @selected(request('status') === 'terbuka')>Terbuka</option>
                <option value="tertutup" @selected(request('status') === 'tertutup')>Tertutup</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="filter" size="15"/> Filter</button>
        <a href="{{ route('shift.index') }}" class="btn btn-light">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Shift</th>
                    <th>Kasir</th>
                    <th>Waktu Buka</th>
                    <th>Waktu Tutup</th>
                    <th class="num">Modal</th>
                    <th class="num">Selisih</th>
                    <th class="num">Transaksi</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shift as $s)
                    <tr>
                        <td><span class="chip">#{{ $s->id }}</span></td>
                        <td>{{ $s->kasir->nama ?? '-' }}</td>
                        <td>{{ tanggal_id($s->waktu_buka, true) }}</td>
                        <td>{{ $s->waktu_tutup ? tanggal_id($s->waktu_tutup, true) : '-' }}</td>
                        <td class="num">{{ rupiah($s->modal_awal) }}</td>
                        <td class="num">
                            @if ($s->selisih === null)
                                <span class="muted">-</span>
                            @else
                                <span style="color: {{ (float) $s->selisih < 0 ? 'var(--merah-600)' : 'var(--hijau-600)' }}; font-weight:700;">
                                    {{ rupiah($s->selisih) }}
                                </span>
                            @endif
                        </td>
                        <td class="num">{{ angka($s->transaksi_count) }}</td>
                        <td>
                            @if ($s->isTerbuka())
                                <span class="badge badge-hijau">Terbuka</span>
                            @else
                                <span class="badge badge-abu">Tertutup</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('shift.show', $s) }}" class="btn btn-light btn-sm"><x-icon name="eye" size="14"/> Rekap</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="empty">
                                <x-icon name="wallet" size="30"/>
                                <strong>Belum ada shift</strong>
                                Kasir dapat membuka shift pertama dari tombol Buka Shift.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $shift->links('partials.pagination') }}
</div>
@endsection
