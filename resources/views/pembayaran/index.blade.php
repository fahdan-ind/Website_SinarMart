@extends('layouts.app')

@section('judul', 'Pembayaran Pemasok')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Keuangan</div>
        <h1>Pembayaran Pemasok</h1>
        <p>Pantau utang faktur, jatuh tempo, dan catat pembayaran agar status utang selalu akurat.</p>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat">
        <div class="stat-top"><div class="stat-icon"><x-icon name="receipt"/></div></div>
        <div class="stat-label">Total Faktur Disetujui</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['total_utang']) }}</div>
        <div class="stat-note">Seluruh penerimaan disetujui</div>
    </div>
    <div class="stat biru">
        <div class="stat-top"><div class="stat-icon"><x-icon name="check-circle"/></div></div>
        <div class="stat-label">Sudah Dibayar</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['total_dibayar']) }}</div>
        <div class="stat-note">Akumulasi pembayaran</div>
    </div>
    <div class="stat amber">
        <div class="stat-top"><div class="stat-icon"><x-icon name="money"/></div></div>
        <div class="stat-label">Sisa Utang</div>
        <div class="stat-value" style="font-size:20px;">{{ rupiah($ringkasan['sisa']) }}</div>
        <div class="stat-note">Kewajiban ke pemasok</div>
    </div>
    <div class="stat merah">
        <div class="stat-top"><div class="stat-icon"><x-icon name="calendar"/></div></div>
        <div class="stat-label">Jatuh Tempo Dekat</div>
        <div class="stat-value">{{ angka($ringkasan['jatuh_tempo_dekat']) }}</div>
        <div class="stat-note">Dalam 7 hari ke depan</div>
    </div>
</div>

<div class="card mb-3">
    <form method="GET" action="{{ route('pembayaran.index') }}" class="filter-bar">
        <div class="field grow">
            <label for="q">Cari faktur / pemasok</label>
            <input id="q" name="q" type="search" class="input" value="{{ request('q') }}" placeholder="Nomor faktur atau nama pemasok...">
        </div>
        <div class="field">
            <label for="pemasok_id">Pemasok</label>
            <select id="pemasok_id" name="pemasok_id" class="select">
                <option value="">Semua pemasok</option>
                @foreach ($pemasok as $p)
                    <option value="{{ $p->id }}" @selected((string) request('pemasok_id') === (string) $p->id)>{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="filter" size="15"/> Filter</button>
        <a href="{{ route('pembayaran.index') }}" class="btn btn-light">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Faktur</th>
                    <th>Pemasok</th>
                    <th>Tanggal</th>
                    <th class="num">Total Faktur</th>
                    <th class="num">Dibayar</th>
                    <th class="num">Sisa</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($penerimaan as $terima)
                    @php
                        $sisa = $terima->sisaUtang();
                        $lewat = $terima->jatuh_tempo && $sisa > 0 && $terima->jatuh_tempo->isPast();
                        $dekat = $terima->jatuh_tempo && $sisa > 0 && ! $lewat && $terima->jatuh_tempo->lte(today()->addDays(7));
                    @endphp
                    <tr>
                        <td><a href="{{ route('pembayaran.show', $terima) }}" class="cell-title">{{ $terima->no_faktur }}</a></td>
                        <td>{{ $terima->pemasok->nama ?? '-' }}</td>
                        <td>{{ tanggal_id($terima->tanggal) }}</td>
                        <td class="num">{{ rupiah($terima->totalFaktur()) }}</td>
                        <td class="num">{{ rupiah($terima->totalDibayar()) }}</td>
                        <td class="num strong">{{ rupiah($sisa) }}</td>
                        <td>
                            @if ($terima->status_bayar === 'tunai')
                                <span class="muted">Tunai</span>
                            @elseif ($terima->jatuh_tempo)
                                <span class="badge {{ $lewat ? 'badge-merah' : ($dekat ? 'badge-amber' : 'badge-abu') }}">
                                    {{ tanggal_id($terima->jatuh_tempo) }}
                                </span>
                                @if ($lewat)
                                    <div class="cell-sub" style="color:var(--merah-600);">Terlambat</div>
                                @elseif ($dekat)
                                    <div class="cell-sub" style="color:#8a6d00;">Segera jatuh tempo</div>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $sisa <= 0.009 ? 'badge-hijau' : ($terima->totalDibayar() > 0 ? 'badge-amber' : 'badge-merah') }}">
                                {{ $terima->statusPembayaran() }}
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('pembayaran.show', $terima) }}" class="btn btn-light btn-sm">
                                <x-icon name="eye" size="14"/> {{ $sisa > 0.009 ? 'Bayar' : 'Detail' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="empty">
                                <x-icon name="money" size="30"/>
                                <strong>Tidak ada faktur disetujui</strong>
                                Pembayaran pemasok muncul setelah penerimaan diverifikasi pemilik.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Rekap Utang per Pemasok</h2>
            <p class="card-sub">Total sisa utang yang belum dibayar</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Pemasok</th><th class="num">Jumlah Faktur</th><th class="num">Total Faktur</th><th class="num">Sisa Utang</th></tr></thead>
            <tbody>
                @forelse ($perPemasok as $nama => $daftar)
                    <tr>
                        <td class="cell-title">{{ $nama }}</td>
                        <td class="num">{{ angka($daftar->count()) }}</td>
                        <td class="num">{{ rupiah($daftar->sum(fn ($p) => $p->totalFaktur())) }}</td>
                        <td class="num strong">{{ rupiah($daftar->sum(fn ($p) => $p->sisaUtang())) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="empty">Belum ada data utang.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
