<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Services\LaporanService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request, LaporanService $laporan)
    {
        $periode = $request->input('periode', 'harian');
        if (! in_array($periode, ['harian', 'mingguan', 'bulanan'], true)) {
            $periode = 'harian';
        }

        $tanggal = Carbon::parse($request->input('tanggal', today()->toDateString()));

        [$awal, $akhir, $judul] = match ($periode) {
            'mingguan' => [$tanggal->copy()->startOfWeek(), $tanggal->copy()->endOfWeek(), 'Minggu '.$tanggal->copy()->startOfWeek()->format('d M').' - '.$tanggal->copy()->endOfWeek()->format('d M Y')],
            'bulanan' => [$tanggal->copy()->startOfMonth(), $tanggal->copy()->endOfMonth(), 'Bulan '.$tanggal->copy()->translatedFormat('F Y')],
            default => [$tanggal->copy()->startOfDay(), $tanggal->copy()->endOfDay(), 'Tanggal '.$tanggal->translatedFormat('d F Y')],
        };

        $rekapMetode = $laporan->rekapMetode($awal, $akhir);
        $totalOmzet = (float) $rekapMetode->sum('total');
        $totalTransaksi = (int) $rekapMetode->sum('jumlah');
        $labaKotor = $laporan->labaKotorRange($awal, $akhir);
        $terlaris = $laporan->barangTerlaris($awal, $akhir, 10);
        $stokMenipis = Barang::stokMenipis()->orderBy('stok')->get();

        $rekap = match ($periode) {
            'mingguan' => $laporan->rekapMingguan(),
            'bulanan' => $laporan->rekapBulanan(),
            default => $laporan->rekapHarian($awal, $akhir),
        };

        $grafik = $laporan->penjualanTujuhHari();

        return view('laporan.index', compact(
            'periode',
            'tanggal',
            'awal',
            'akhir',
            'judul',
            'rekapMetode',
            'totalOmzet',
            'totalTransaksi',
            'labaKotor',
            'terlaris',
            'stokMenipis',
            'rekap',
            'grafik'
        ));
    }
}
