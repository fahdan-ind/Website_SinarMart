<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Retur;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanService
{
    public function ringkasanHariIni(?Carbon $tanggal = null): array
    {
        $tanggal ??= now();
        $awal = $tanggal->copy()->startOfDay();
        $akhir = $tanggal->copy()->endOfDay();

        $penjualan = (float) Transaksi::where('status', 'lunas')
            ->whereBetween('waktu', [$awal, $akhir])
            ->sum('total');

        $jumlahTransaksi = (int) Transaksi::where('status', 'lunas')
            ->whereBetween('waktu', [$awal, $akhir])
            ->count();

        $labaKotor = (float) DB::table('detail_transaksi as dt')
            ->join('transaksi as t', 't.id', '=', 'dt.transaksi_id')
            ->where('t.status', 'lunas')
            ->whereBetween('t.waktu', [$awal, $akhir])
            ->sum(DB::raw('(dt.harga_satuan - dt.harga_beli) * dt.jumlah'));

        $perMetode = DB::table('transaksi')
            ->select('metode', DB::raw('COUNT(*) as jumlah'), DB::raw('SUM(total) as total'))
            ->where('status', 'lunas')
            ->whereBetween('waktu', [$awal, $akhir])
            ->groupBy('metode')
            ->get();

        $terlaris = DB::table('detail_transaksi as dt')
            ->join('transaksi as t', 't.id', '=', 'dt.transaksi_id')
            ->join('barang as b', 'b.kode', '=', 'dt.kode_barang')
            ->select('dt.kode_barang', 'b.nama', DB::raw('SUM(dt.jumlah) as jumlah_terjual'), DB::raw('SUM(dt.jumlah * dt.harga_satuan) as omzet'))
            ->where('t.status', 'lunas')
            ->whereBetween('t.waktu', [$awal, $akhir])
            ->groupBy('dt.kode_barang', 'b.nama')
            ->orderByDesc('jumlah_terjual')
            ->limit(5)
            ->get();

        $stokMenipis = Barang::stokMenipis()->orderBy('stok')->limit(8)->get();

        return [
            'tanggal' => $tanggal,
            'penjualan' => $penjualan,
            'jumlah_transaksi' => $jumlahTransaksi,
            'laba_kotor' => $labaKotor,
            'per_metode' => $perMetode,
            'terlaris' => $terlaris,
            'stok_menipis' => $stokMenipis,
            'penerimaan_menunggu' => Penerimaan::where('status_verifikasi', 'menunggu')->count(),
            'retur_menunggu' => Retur::where('status', 'menunggu')->count(),
            'transaksi_duplikat' => Transaksi::where('status', 'diduga_duplikat')->count(),
            'total_barang_aktif' => Barang::where('aktif', 1)->count(),
            'nilai_stok' => (float) Barang::where('aktif', 1)->sum(DB::raw('stok * harga_beli')),
        ];
    }

    /**
     * Omzet 7 hari terakhir untuk grafik dashboard.
     */
    public function penjualanTujuhHari(): Collection
    {
        $mulai = now()->subDays(6)->startOfDay();

        $rows = DB::table('transaksi')
            ->select(DB::raw('DATE(waktu) as tanggal'), DB::raw('SUM(total) as total'))
            ->where('status', 'lunas')
            ->where('waktu', '>=', $mulai)
            ->groupBy(DB::raw('DATE(waktu)'))
            ->pluck('total', 'tanggal');

        return collect(range(6, 0))->map(function ($mundur) use ($rows) {
            $tanggal = now()->subDays($mundur)->toDateString();

            return (object) [
                'tanggal' => Carbon::parse($tanggal),
                'total' => (float) ($rows[$tanggal] ?? 0),
            ];
        });
    }

    public function labaKotorRange(Carbon $awal, Carbon $akhir): float
    {
        return (float) DB::table('detail_transaksi as dt')
            ->join('transaksi as t', 't.id', '=', 'dt.transaksi_id')
            ->where('t.status', 'lunas')
            ->whereBetween('t.waktu', [$awal, $akhir])
            ->sum(DB::raw('(dt.harga_satuan - dt.harga_beli) * dt.jumlah'));
    }

    public function rekapMetode(Carbon $awal, Carbon $akhir): Collection
    {
        return DB::table('transaksi')
            ->select('metode', DB::raw('COUNT(*) as jumlah'), DB::raw('SUM(total) as total'))
            ->where('status', 'lunas')
            ->whereBetween('waktu', [$awal, $akhir])
            ->groupBy('metode')
            ->orderBy('metode')
            ->get();
    }

    public function barangTerlaris(Carbon $awal, Carbon $akhir, int $limit = 10): Collection
    {
        return DB::table('detail_transaksi as dt')
            ->join('transaksi as t', 't.id', '=', 'dt.transaksi_id')
            ->join('barang as b', 'b.kode', '=', 'dt.kode_barang')
            ->select(
                'dt.kode_barang',
                'b.nama',
                DB::raw('SUM(dt.jumlah) as jumlah_terjual'),
                DB::raw('SUM(dt.jumlah * dt.harga_satuan) as omzet'),
                DB::raw('SUM((dt.harga_satuan - dt.harga_beli) * dt.jumlah) as laba')
            )
            ->where('t.status', 'lunas')
            ->whereBetween('t.waktu', [$awal, $akhir])
            ->groupBy('dt.kode_barang', 'b.nama')
            ->orderByDesc('jumlah_terjual')
            ->limit($limit)
            ->get();
    }

    public function rekapHarian(Carbon $awal, Carbon $akhir): Collection
    {
        return DB::table('v_laporan_penjualan_harian')
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->orderByDesc('tanggal')
            ->get();
    }

    public function rekapMingguan(): Collection
    {
        return DB::table('v_laporan_penjualan_mingguan')
            ->orderByDesc('tahun_minggu')
            ->limit(12)
            ->get();
    }

    public function rekapBulanan(): Collection
    {
        return DB::table('v_laporan_penjualan_bulanan')
            ->orderByDesc('bulan')
            ->limit(12)
            ->get();
    }
}
