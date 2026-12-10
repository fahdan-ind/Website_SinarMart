<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JejakController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PemasokPortalController;
use App\Http\Controllers\PembayaranPemasokController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Master barang & stok: pemilik dan admin gudang.
    Route::middleware('role:pemilik,admin_gudang')->group(function () {
        Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
        Route::get('/barang/tambah', [BarangController::class, 'create'])->name('barang.create');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::get('/barang/{barang}', [BarangController::class, 'show'])->name('barang.show');
        Route::get('/barang/{barang}/ubah', [BarangController::class, 'edit'])->name('barang.edit');
        Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
        Route::post('/barang/{barang}/toggle-aktif', [BarangController::class, 'toggleAktif'])->name('barang.toggle-aktif');

        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::post('/stok/{barang}/penyesuaian', [StokController::class, 'penyesuaian'])->name('stok.penyesuaian');

        Route::get('/penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');
        Route::get('/penerimaan/tambah', [PenerimaanController::class, 'create'])->name('penerimaan.create');
        Route::post('/penerimaan', [PenerimaanController::class, 'store'])->name('penerimaan.store');
        Route::get('/penerimaan/{penerimaan}', [PenerimaanController::class, 'show'])->name('penerimaan.show');

        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/tambah', [PesananController::class, 'create'])->name('pesanan.create');
        Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
        Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
        Route::post('/pesanan/{pesanan}/kirim', [PesananController::class, 'kirim'])->name('pesanan.kirim');

        Route::get('/pembayaran-pemasok', [PembayaranPemasokController::class, 'index'])->name('pembayaran.index');
        Route::get('/pembayaran-pemasok/{penerimaan}', [PembayaranPemasokController::class, 'show'])->name('pembayaran.show');
        Route::post('/pembayaran-pemasok/{penerimaan}', [PembayaranPemasokController::class, 'store'])->name('pembayaran.store');
    });

    // Verifikasi penerimaan dan keputusan barang rusak: hanya pemilik.
    Route::middleware('role:pemilik')->group(function () {
        Route::post('/penerimaan/{penerimaan}/verifikasi', [PenerimaanController::class, 'verifikasi'])->name('penerimaan.verifikasi');
        Route::post('/penerimaan/{penerimaan}/detail/{detail}/keputusan-rusak', [PenerimaanController::class, 'keputusanRusak'])->name('penerimaan.keputusan-rusak');
        Route::post('/barang/{barang}/harga-khusus', [BarangController::class, 'setHargaKhusus'])->name('barang.harga-khusus');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/jejak-perubahan', [JejakController::class, 'index'])->name('jejak.index');
    });

    // Transaksi: pemilik, kasir, admin gudang (baca).
    Route::middleware('role:pemilik,kasir,admin_gudang')->group(function () {
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
    });

    // POS kasir: membuat transaksi penjualan baru.
    Route::middleware('role:kasir')->group(function () {
        Route::get('/kasir/transaksi/baru', [PosController::class, 'create'])->name('kasir.pos');
        Route::post('/kasir/transaksi', [PosController::class, 'store'])->name('kasir.pos.store');
    });
    Route::post('/transaksi/{transaksi}/tandai-duplikat', [TransaksiController::class, 'tandaiDuplikat'])
        ->middleware('role:pemilik')->name('transaksi.tandai-duplikat');

    // Retur: pemilik dan kasir.
    Route::middleware('role:pemilik,kasir')->group(function () {
        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::get('/retur/tambah', [ReturController::class, 'create'])->name('retur.create');
        Route::post('/retur', [ReturController::class, 'store'])->name('retur.store');
        Route::get('/retur/{retur}', [ReturController::class, 'show'])->name('retur.show');
    });
    Route::post('/retur/{retur}/setujui', [ReturController::class, 'setujui'])
        ->middleware('role:pemilik')->name('retur.setujui');

    // Shift: pemilik dan kasir.
    Route::middleware('role:pemilik,kasir')->group(function () {
        Route::get('/shift', [ShiftController::class, 'index'])->name('shift.index');
        Route::get('/shift/buka', [ShiftController::class, 'buka'])->name('shift.buka');
        Route::post('/shift/buka', [ShiftController::class, 'bukaStore'])->name('shift.buka.store');
        Route::get('/shift/{shift}', [ShiftController::class, 'show'])->name('shift.show');
        Route::post('/shift/{shift}/tutup', [ShiftController::class, 'tutup'])->name('shift.tutup');
    });

    // Portal pemasok: hanya data milik pemasok yang login.
    Route::prefix('pemasok')->name('pemasok.')->middleware('role:pemasok')->group(function () {
        Route::get('/', [PemasokPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/pesanan', [PemasokPortalController::class, 'pesanan'])->name('pesanan');
        Route::get('/pesanan/{pesanan}', [PemasokPortalController::class, 'pesananShow'])->name('pesanan.show');
        Route::post('/pesanan/{pesanan}/konfirmasi', [PemasokPortalController::class, 'konfirmasi'])->name('pesanan.konfirmasi');
        Route::get('/penerimaan', [PemasokPortalController::class, 'penerimaan'])->name('penerimaan');
        Route::get('/penerimaan/{penerimaan}', [PemasokPortalController::class, 'penerimaanShow'])->name('penerimaan.show');
        Route::get('/pembayaran', [PemasokPortalController::class, 'pembayaran'])->name('pembayaran');
    });
});
