@extends('layouts.app')

@section('judul', 'Transaksi Baru')

@section('content')
@php
    $dataProduk = $barang->map(fn ($b) => [
        'kode' => $b->kode,
        'nama' => $b->nama,
        'harga' => (float) $b->harga_efektif,
        'stok' => (int) $b->stok,
    ])->values();
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Kasir &middot; Shift #{{ $shift->id }}</div>
        <h1>Transaksi Penjualan Baru</h1>
        <p>Pilih barang, atur jumlah, lalu proses pembayaran. Stok berkurang otomatis setelah transaksi tersimpan.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('shift.show', $shift) }}" class="btn btn-light"><x-icon name="wallet" size="15"/> Rekap shift</a>
        <a href="{{ route('transaksi.index') }}" class="btn btn-light"><x-icon name="receipt" size="15"/> Riwayat</a>
    </div>
</div>

<div class="pos-layout">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Pilih Barang</h2>
                <p class="card-sub">{{ $barang->count() }} barang aktif tersedia</p>
            </div>
            <span class="badge badge-hijau">{{ $shift->kasir->nama ?? auth()->user()->nama }}</span>
        </div>
        <div class="card-body">
            <div class="field mb-2">
                <input id="cari-produk" type="search" class="input" placeholder="Cari nama atau kode barang, lalu tekan Enter untuk menambah..." autofocus>
            </div>

            <div class="produk-grid" id="produk-grid">
                @foreach ($barang as $b)
                    <button type="button" class="produk-kartu" data-kode="{{ $b->kode }}" data-nama="{{ $b->nama }}"
                            data-harga="{{ $b->harga_efektif }}" data-stok="{{ $b->stok }}"
                            {{ $b->stok <= 0 ? 'disabled' : '' }}>
                        <div class="produk-kode">{{ $b->kode }}</div>
                        <div class="produk-nama">{{ $b->nama }}</div>
                        <div class="produk-harga">{{ rupiah($b->harga_efektif) }}</div>
                        <div class="produk-stok">
                            @if ($b->stok <= 0)
                                <span class="badge badge-merah">Habis</span>
                            @elseif ($b->stok <= $b->stok_minimum)
                                <span class="badge badge-amber">Stok {{ $b->stok }}</span>
                            @else
                                <span class="badge badge-hijau">Stok {{ $b->stok }}</span>
                            @endif
                            @if ($b->hargaKhususAktif)
                                <span class="badge badge-ungu">Khusus</span>
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>

            <div class="empty" id="produk-kosong" style="display:none;">
                <x-icon name="search" size="26"/>
                <strong>Barang tidak ditemukan</strong>
                Coba kata kunci lain.
            </div>
        </div>
    </div>

    <div class="card pos-cart">
        <div class="card-head">
            <div>
                <h2 class="card-title">Keranjang</h2>
                <p class="card-sub" id="ringkas-keranjang">Belum ada barang</p>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" id="kosongkan">Kosongkan</button>
        </div>
        <div class="card-body">
            <div id="keranjang-list"></div>

            <div id="keranjang-kosong" class="empty" style="padding:24px 10px;">
                <x-icon name="cart" size="28"/>
                <strong>Keranjang kosong</strong>
                Klik barang di sebelah kiri untuk menambahkan.
            </div>

            <div class="summary-box mt-2">
                <div class="summary-row">
                    <span class="label">Subtotal</span>
                    <strong id="subtotal">Rp 0</strong>
                </div>
                <div class="summary-row">
                    <span class="label">Diskon otomatis</span>
                    <strong id="diskon">Rp 0</strong>
                </div>
                <div class="summary-row total">
                    <span class="label">Total</span>
                    <strong id="total">Rp 0</strong>
                </div>
            </div>

            <form method="POST" action="{{ route('kasir.pos.store') }}" id="form-pos" class="mt-2">
                @csrf
                <div id="input-tersembunyi"></div>

                <div class="field mb-1">
                    <label for="metode">Metode Pembayaran</label>
                    <select id="metode" name="metode" class="select" required>
                        <option value="tunai">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>

                <div id="box-tunai">
                    <div class="field mb-1">
                        <label for="nominal_bayar">Nominal Diterima (Rp)</label>
                        <input id="nominal_bayar" name="nominal_bayar" type="number" min="0" step="1" class="input" placeholder="0">
                    </div>
                    <div class="flex flex-wrap gap-1 mb-1">
                        <button type="button" class="btn btn-light btn-sm" data-uang="pas">Uang pas</button>
                        <button type="button" class="btn btn-light btn-sm" data-uang="50000">50.000</button>
                        <button type="button" class="btn btn-light btn-sm" data-uang="100000">100.000</button>
                        <button type="button" class="btn btn-light btn-sm" data-uang="200000">200.000</button>
                    </div>
                    <div class="summary-row" style="border-top:0; padding-top:0;">
                        <span class="label">Kembalian</span>
                        <strong id="kembalian" style="color:var(--hijau-600);">Rp 0</strong>
                    </div>
                </div>

                <div id="box-non-tunai" style="display:none;">
                    <div class="field mb-1">
                        <label for="bukti_bayar">Nomor Bukti QRIS / Transfer</label>
                        <input id="bukti_bayar" name="bukti_bayar" type="text" class="input" maxlength="255" placeholder="Contoh: QR-01928">
                    </div>
                    <div class="note amber" style="font-size:11.5px; padding:9px 11px;">
                        Nominal pembayaran non-tunai otomatis sama dengan total belanja.
                    </div>
                </div>

                <div class="note mb-2" style="font-size:11.5px; padding:9px 11px;">
                    Diskon otomatis 5% untuk belanja di atas Rp 100.000.
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block" id="tombol-simpan" disabled>
                    <x-icon name="check-circle" size="16"/> Simpan Transaksi
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var produk = {!! json_encode($dataProduk) !!};
    var peta = {};
    produk.forEach(function (p) { peta[p.kode] = p; });

    var keranjang = {};
    var list = document.getElementById('keranjang-list');
    var kosong = document.getElementById('keranjang-kosong');
    var ringkas = document.getElementById('ringkas-keranjang');
    var inputTersembunyi = document.getElementById('input-tersembunyi');
    var tombolSimpan = document.getElementById('tombol-simpan');
    var metode = document.getElementById('metode');
    var nominal = document.getElementById('nominal_bayar');
    var bukti = document.getElementById('bukti_bayar');
    var boxTunai = document.getElementById('box-tunai');
    var boxNonTunai = document.getElementById('box-non-tunai');
    var totalSaatIni = 0;

    function rupiah(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function hitung() {
        var subtotal = 0;
        var jumlahItem = 0;

        Object.keys(keranjang).forEach(function (kode) {
            var item = keranjang[kode];
            subtotal += item.harga * item.jumlah;
            jumlahItem += item.jumlah;
        });

        var diskon = subtotal > 100000 ? Math.round(subtotal * 0.05) : 0;
        totalSaatIni = subtotal - diskon;

        document.getElementById('subtotal').textContent = rupiah(subtotal);
        document.getElementById('diskon').textContent = rupiah(diskon);
        document.getElementById('total').textContent = rupiah(totalSaatIni);
        ringkas.textContent = jumlahItem > 0 ? jumlahItem + ' item di keranjang' : 'Belum ada barang';
        tombolSimpan.disabled = jumlahItem === 0;

        if (metode.value !== 'tunai') {
            nominal.value = totalSaatIni;
        }

        var kembali = parseFloat(nominal.value || 0) - totalSaatIni;
        var elKembali = document.getElementById('kembalian');
        elKembali.textContent = rupiah(Math.max(0, kembali));
        elKembali.style.color = kembali < 0 ? 'var(--merah-600)' : 'var(--hijau-600)';

        inputTersembunyi.innerHTML = '';
        Object.keys(keranjang).forEach(function (kode, i) {
            var a = document.createElement('input');
            a.type = 'hidden'; a.name = 'items[' + i + '][kode]'; a.value = kode;
            var b = document.createElement('input');
            b.type = 'hidden'; b.name = 'items[' + i + '][jumlah]'; b.value = keranjang[kode].jumlah;
            inputTersembunyi.appendChild(a);
            inputTersembunyi.appendChild(b);
        });
    }

    function gambar() {
        list.innerHTML = '';
        var kodeList = Object.keys(keranjang);

        kosong.style.display = kodeList.length ? 'none' : '';

        kodeList.forEach(function (kode) {
            var item = keranjang[kode];
            var baris = document.createElement('div');
            baris.className = 'cart-row';
            baris.innerHTML =
                '<div class="cart-info">' +
                    '<strong>' + item.nama + '</strong>' +
                    '<span>' + rupiah(item.harga) + ' &middot; stok ' + item.stok + '</span>' +
                '</div>' +
                '<div class="cart-qty">' +
                    '<button type="button" data-aksi="kurang">−</button>' +
                    '<input type="number" min="1" max="' + item.stok + '" value="' + item.jumlah + '">' +
                    '<button type="button" data-aksi="tambah">+</button>' +
                '</div>' +
                '<div class="cart-subtotal">' + rupiah(item.harga * item.jumlah) + '</div>' +
                '<button type="button" class="cart-hapus" title="Hapus">×</button>';

            baris.querySelector('[data-aksi="kurang"]').addEventListener('click', function () {
                ubah(kode, -1);
            });
            baris.querySelector('[data-aksi="tambah"]').addEventListener('click', function () {
                ubah(kode, 1);
            });
            baris.querySelector('input').addEventListener('change', function () {
                setJumlah(kode, parseInt(this.value || 1, 10));
            });
            baris.querySelector('.cart-hapus').addEventListener('click', function () {
                delete keranjang[kode];
                gambar(); hitung();
            });

            list.appendChild(baris);
        });

        hitung();
    }

    function setJumlah(kode, jumlah) {
        var item = keranjang[kode];
        if (!item) return;
        if (isNaN(jumlah) || jumlah < 1) jumlah = 1;
        if (jumlah > item.stok) {
            jumlah = item.stok;
            alert('Stok ' + item.nama + ' hanya ' + item.stok + '.');
        }
        item.jumlah = jumlah;
        gambar();
    }

    function ubah(kode, delta) {
        var item = keranjang[kode];
        if (!item) return;
        if (delta > 0 && item.jumlah >= item.stok) {
            alert('Stok ' + item.nama + ' hanya ' + item.stok + '.');
            return;
        }
        setJumlah(kode, item.jumlah + delta);
    }

    function tambah(kode) {
        var p = peta[kode];
        if (!p || p.stok <= 0) return;

        if (keranjang[kode]) {
            ubah(kode, 1);
        } else {
            keranjang[kode] = { kode: kode, nama: p.nama, harga: p.harga, stok: p.stok, jumlah: 1 };
            gambar();
        }
    }

    document.querySelectorAll('.produk-kartu').forEach(function (kartu) {
        kartu.addEventListener('click', function () { tambah(kartu.dataset.kode); });
    });

    document.getElementById('cari-produk').addEventListener('input', function () {
        var q = this.value.toLowerCase().trim();
        var tampil = 0;
        document.querySelectorAll('.produk-kartu').forEach(function (kartu) {
            var cocok = kartu.dataset.nama.toLowerCase().indexOf(q) !== -1 || kartu.dataset.kode.toLowerCase().indexOf(q) !== -1;
            kartu.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });
        document.getElementById('produk-kosong').style.display = tampil ? 'none' : '';
    });

    document.getElementById('cari-produk').addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        var q = this.value.trim().toUpperCase();
        if (peta[q]) {
            tambah(q);
            this.value = '';
            this.dispatchEvent(new Event('input'));
        }
    });

    document.getElementById('kosongkan').addEventListener('click', function () {
        if (Object.keys(keranjang).length && confirm('Kosongkan seluruh keranjang?')) {
            keranjang = {};
            gambar(); hitung();
        }
    });

    metode.addEventListener('change', function () {
        var tunai = metode.value === 'tunai';
        boxTunai.style.display = tunai ? '' : 'none';
        boxNonTunai.style.display = tunai ? 'none' : '';
        nominal.required = tunai;
        bukti.required = !tunai;
        if (!tunai) nominal.value = totalSaatIni;
        hitung();
    });

    nominal.addEventListener('input', hitung);

    document.querySelectorAll('[data-uang]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            nominal.value = tombol.dataset.uang === 'pas' ? totalSaatIni : parseInt(tombol.dataset.uang, 10);
            hitung();
        });
    });

    document.getElementById('form-pos').addEventListener('submit', function (e) {
        if (!Object.keys(keranjang).length) {
            e.preventDefault();
            alert('Keranjang masih kosong.');
            return;
        }

        if (metode.value === 'tunai' && parseFloat(nominal.value || 0) < totalSaatIni) {
            e.preventDefault();
            alert('Nominal pembayaran tunai kurang dari total belanja.');
        }
    });

    gambar();
})();
</script>
@endpush
