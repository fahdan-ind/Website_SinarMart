@extends('layouts.app')

@section('judul', $barang->nama)

@section('content')
@php $bisaKelola = in_array(auth()->user()->peran, ['pemilik', 'admin_gudang'], true); @endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Detail Barang</div>
        <h1>{{ $barang->nama }}</h1>
        <p>
            <span class="chip">{{ $barang->kode }}</span>
            <span class="badge {{ $barang->aktif ? 'badge-hijau' : 'badge-abu' }}">{{ $barang->aktif ? 'Aktif' : 'Nonaktif' }}</span>
            @if ($barang->stok <= $barang->stok_minimum && $barang->aktif)
                <span class="badge badge-amber">Stok menipis</span>
            @endif
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('barang.index') }}" class="btn btn-light"><x-icon name="arrow-left" size="15"/> Daftar Barang</a>
        @if ($bisaKelola)
            <a href="{{ route('barang.edit', $barang) }}" class="btn btn-primary"><x-icon name="edit" size="15"/> Ubah Barang</a>
        @endif
    </div>
</div>

<div class="detail-grid">
    <div>
        <div class="card mb-3">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Informasi Barang</h2>
                    <p class="card-sub">Data katalog dan posisi stok saat ini</p>
                </div>
            </div>
            <div class="card-body">
                <dl class="kv">
                    <dt>Kode</dt><dd>{{ $barang->kode }}</dd>
                    <dt>Nama</dt><dd>{{ $barang->nama }}</dd>
                    <dt>Kategori</dt><dd>{{ $barang->kategori }}</dd>
                    <dt>Satuan</dt><dd>{{ $barang->satuan }}</dd>
                    <dt>Harga beli</dt><dd>{{ rupiah($barang->harga_beli) }}</dd>
                    <dt>Harga jual normal</dt><dd>{{ rupiah($barang->harga_jual) }}</dd>
                    <dt>Harga jual efektif</dt>
                    <dd>
                        {{ rupiah($hargaAktif->harga_jual ?? $barang->harga_jual) }}
                        @if ($hargaAktif)
                            <span class="badge badge-ungu" style="margin-left:6px;">Harga khusus</span>
                        @endif
                    </dd>
                    <dt>Stok tersedia</dt><dd>{{ angka($barang->stok) }} {{ $barang->satuan }}</dd>
                    <dt>Stok minimum</dt><dd>{{ angka($barang->stok_minimum) }} {{ $barang->satuan }}</dd>
                    <dt>Stok rusak</dt><dd>{{ angka($barang->stok_rusak) }} {{ $barang->satuan }}</dd>
                    <dt>Nilai stok</dt><dd>{{ rupiah($barang->stok * $barang->harga_beli) }}</dd>
                </dl>

                <div class="divider"></div>

                <div class="grid grid-3">
                    <div>
                        <div class="stat-label">Margin satuan</div>
                        <strong>{{ rupiah(($hargaAktif->harga_jual ?? $barang->harga_jual) - $barang->harga_beli) }}</strong>
                    </div>
                    <div>
                        <div class="stat-label">Margin (%)</div>
                        <strong>
                            @php
                                $jual = (float) ($hargaAktif->harga_jual ?? $barang->harga_jual);
                                $beli = (float) $barang->harga_beli;
                            @endphp
                            {{ $jual > 0 ? angka((($jual - $beli) / $jual) * 100, 1) : '0' }}%
                        </strong>
                    </div>
                    <div>
                        <div class="stat-label">Status</div>
                        <strong>{{ $barang->aktif ? 'Dijual' : 'Tidak dijual' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Jejak Perubahan Barang</h2>
                    <p class="card-sub">Sepuluh catatan audit terakhir untuk barang ini</p>
                </div>
            </div>
            <div class="card-body">
                @if ($jejak->isEmpty())
                    <div class="empty">
                        <x-icon name="history" size="28"/>
                        <strong>Belum ada jejak perubahan</strong>
                        Perubahan harga, stok, dan status barang akan tercatat di sini.
                    </div>
                @else
                    <div class="timeline">
                        @foreach ($jejak as $catatan)
                            <div class="timeline-item">
                                <strong>{{ $catatan->aksi }}</strong>
                                <span>{{ tanggal_id($catatan->waktu, true) }} &middot; {{ $catatan->pengguna->nama ?? 'Sistem' }}</span>
                                @if ($catatan->alasan)
                                    <p>{{ $catatan->alasan }}</p>
                                @endif
                                @if ($catatan->nilai_lama || $catatan->nilai_baru)
                                    <p style="font-size:11px; color:var(--tinta-50);">
                                        @if ($catatan->nilai_lama) Dari: {{ $catatan->nilai_lama }} @endif
                                        @if ($catatan->nilai_baru) &rarr; {{ $catatan->nilai_baru }} @endif
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div>
        @if ($bisaKelola)
            <div class="card mb-3">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Tindakan</h2>
                        <p class="card-sub">Perubahan tercatat pada jejak audit</p>
                    </div>
                </div>
                <div class="card-body">
                    <a href="{{ route('barang.edit', $barang) }}" class="btn btn-light btn-block mb-1"><x-icon name="edit" size="14"/> Ubah data barang</a>
                    <a href="{{ route('stok.index', ['q' => $barang->kode]) }}" class="btn btn-light btn-block mb-1"><x-icon name="layers" size="14"/> Sesuaikan stok</a>
                    <form method="POST" action="{{ route('barang.toggle-aktif', $barang) }}"
                          data-konfirmasi="Ubah status barang {{ $barang->nama }}?">
                        @csrf
                        <button type="submit" class="btn {{ $barang->aktif ? 'btn-danger' : 'btn-primary' }} btn-block">
                            <x-icon name="{{ $barang->aktif ? 'slash' : 'check' }}" size="14"/>
                            {{ $barang->aktif ? 'Nonaktifkan barang' : 'Aktifkan kembali' }}
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Harga Khusus</h2>
                    <p class="card-sub">Harga di bawah harga beli hanya untuk pemilik</p>
                </div>
            </div>
            <div class="card-body">
                @if ($hargaAktif)
                    <div class="note mb-2">
                        Harga khusus aktif: <strong>{{ rupiah($hargaAktif->harga_jual) }}</strong><br>
                        Disetujui {{ tanggal_id($hargaAktif->waktu, true) }} oleh {{ $hargaAktif->disetujuiOleh->nama ?? 'Pemilik' }}.
                        <br>Alasan: {{ $hargaAktif->alasan }}
                    </div>
                @else
                    <p class="muted" style="font-size:12px;">Belum ada harga khusus aktif. Harga jual normal digunakan.</p>
                @endif

                @if (auth()->user()->peran === 'pemilik')
                    <form method="POST" action="{{ route('barang.harga-khusus', $barang) }}">
                        @csrf
                        <div class="field mb-1">
                            <label for="harga_jual">Harga khusus baru</label>
                            <input id="harga_jual" name="harga_jual" type="number" min="1" step="1" class="input @error('harga_jual') is-error @enderror"
                                   value="{{ old('harga_jual') }}" placeholder="Harus di bawah {{ rupiah($barang->harga_beli) }}" required>
                            @error('harga_jual')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field mb-2">
                            <label for="alasan">Alasan persetujuan</label>
                            <textarea id="alasan" name="alasan" class="textarea" maxlength="255" placeholder="Contoh: program cuci gudang" required>{{ old('alasan') }}</textarea>
                            @error('alasan')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <button type="submit" class="btn btn-amber btn-block"><x-icon name="tag" size="14"/> Setujui harga khusus</button>
                    </form>
                @else
                    <p class="muted" style="font-size:12px; margin-bottom:0;">Hanya pemilik yang dapat menyetujui harga khusus.</p>
                @endif

                @if ($barang->hargaKhusus->isNotEmpty())
                    <div class="divider"></div>
                    <div class="stat-label mb-1">Riwayat harga khusus</div>
                    @foreach ($barang->hargaKhusus->take(5) as $hk)
                        <div class="summary-row">
                            <span class="label">{{ tanggal_id($hk->waktu) }}</span>
                            <strong>{{ rupiah($hk->harga_jual) }} {!! $hk->aktif ? '<span class="badge badge-hijau">aktif</span>' : '' !!}</strong>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
