<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Pesanan;
use App\Models\Pengguna;
use App\Models\Retur;
use App\Models\Transaksi;

class NavService
{
    /**
     * Hitung jumlah pekerjaan yang menunggu, untuk badge pada navigasi.
     * Hasil di-cache per request agar tidak query berulang.
     */
    public function untuk(?Pengguna $pengguna): array
    {
        if (! $pengguna) {
            return [];
        }

        if ($pengguna->isPemasok()) {
            return [
                'pesanan_masuk' => Pesanan::where('pemasok_id', $pengguna->pemasok_id)
                    ->where('status', 'dikirim')
                    ->count(),
                'pembayaran' => Penerimaan::where('pemasok_id', $pengguna->pemasok_id)
                    ->where('status_verifikasi', 'disetujui')
                    ->where('status_bayar', 'utang')
                    ->count(),
            ];
        }

        return [
            'penerimaan' => Penerimaan::where('status_verifikasi', 'menunggu')->count(),
            'retur' => Retur::where('status', 'menunggu')->count(),
            'duplikat' => Transaksi::where('status', 'diduga_duplikat')->count(),
            'stok' => Barang::stokMenipis()->count(),
        ];
    }
}
