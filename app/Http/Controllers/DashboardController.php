<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Pesanan;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\LaporanService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LaporanService $laporan)
    {
        $user = $request->user();

        if ($user->isPemasok()) {
            return redirect()->route('pemasok.dashboard');
        }

        $ringkasan = $laporan->ringkasanHariIni();
        $grafik = $laporan->penjualanTujuhHari();

        $shiftAktif = null;
        if ($user->isKasir()) {
            $shiftAktif = Shift::with('kasir')
                ->where('kasir_id', $user->id)
                ->whereNull('waktu_tutup')
                ->where('terkunci', 0)
                ->first();
        }

        $shiftTerbuka = Shift::with('kasir')
            ->whereNull('waktu_tutup')
            ->where('terkunci', 0)
            ->orderByDesc('waktu_buka')
            ->get();

        $transaksiTerbaru = Transaksi::with('shift.kasir')
            ->orderByDesc('waktu')
            ->limit(6)
            ->get();

        $penerimaanTerbaru = Penerimaan::with(['pemasok', 'detail'])
            ->orderByDesc('tanggal')
            ->limit(5)
            ->get();

        $pesananAktif = Pesanan::with(['pemasok', 'detail'])
            ->whereIn('status', ['draft', 'dikirim', 'dikonfirmasi'])
            ->orderByDesc('tanggal')
            ->limit(5)
            ->get();

        $stokKritis = Barang::stokMenipis()->orderBy('stok')->limit(6)->get();

        return view('dashboard.index', compact(
            'user',
            'ringkasan',
            'grafik',
            'shiftAktif',
            'shiftTerbuka',
            'transaksiTerbaru',
            'penerimaanTerbaru',
            'pesananAktif',
            'stokKritis'
        ));
    }
}
