<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaksi::with(['shift.kasir', 'detail'])->withCount('detail');

        if ($request->filled('dari')) {
            $query->whereDate('waktu', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $query->whereDate('waktu', '<=', $request->sampai);
        }

        if ($request->filled('metode')) {
            $query->where('metode', $request->metode);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where('no_transaksi', 'like', "%{$q}%");
        }

        $transaksi = $query->orderByDesc('waktu')->paginate(12)->withQueryString();

        $ringkasan = [
            'jumlah' => Transaksi::where('status', 'lunas')->count(),
            'omzet' => (float) Transaksi::where('status', 'lunas')->sum('total'),
            'duplikat' => Transaksi::where('status', 'diduga_duplikat')->count(),
            'hari_ini' => (float) Transaksi::where('status', 'lunas')->whereDate('waktu', today())->sum('total'),
        ];

        $kandidatDuplikat = $this->kandidatDuplikat();

        return view('transaksi.index', compact('transaksi', 'ringkasan', 'kandidatDuplikat'));
    }

    public function show(Transaksi $transaksi)
    {
        $transaksi->load(['detail.barang', 'shift.kasir', 'retur.barang', 'retur.disetujuiOleh', 'diskonOleh']);
        $kandidat = $this->kandidatDuplikat($transaksi->id);

        return view('transaksi.show', compact('transaksi', 'kandidat'));
    }

    public function tandaiDuplikat(Request $request, Transaksi $transaksi)
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'alasan.required' => 'Alasan penandaan duplikat wajib diisi.',
            'alasan.min' => 'Alasan minimal 10 karakter agar dapat diaudit.',
        ]);

        if ($transaksi->status !== 'lunas') {
            return back()->with('gagal', 'Hanya transaksi berstatus lunas yang dapat ditandai diduga duplikat.');
        }

        $terupdate = DB::table('transaksi')
            ->where('id', $transaksi->id)
            ->where('status', 'lunas')
            ->update(['status' => 'diduga_duplikat']);

        if (! $terupdate) {
            return back()->with('gagal', 'Transaksi tidak dapat ditandai. Periksa kembali statusnya.');
        }

        app(AuditService::class)->catat(
            'transaksi',
            'TANDAI_DUPLIKAT',
            "no_transaksi={$transaksi->no_transaksi}; status=lunas",
            "no_transaksi={$transaksi->no_transaksi}; status=diduga_duplikat",
            $data['alasan']
        );

        return redirect()->route('transaksi.show', $transaksi)->with('sukses', 'Transaksi ditandai diduga duplikat. Perubahan tercatat pada jejak perubahan; transaksi tidak dihapus maupun diubah nilainya.');
    }

    /**
     * Cari pasangan transaksi dengan shift sama, total sama, dan waktu berdekatan.
     */
    private function kandidatDuplikat(?int $transaksiId = null)
    {
        $query = DB::table('transaksi as a')
            ->join('transaksi as b', function ($join) {
                $join->on('a.shift_id', '=', 'b.shift_id')
                    ->on('a.total', '=', 'b.total')
                    ->whereColumn('a.id', '<', 'b.id')
                    ->whereRaw('ABS(TIMESTAMPDIFF(SECOND, a.waktu, b.waktu)) <= 300');
            })
            ->where('a.status', 'lunas')
            ->where('b.status', 'lunas')
            ->select(
                'a.id as id_a',
                'a.no_transaksi as no_a',
                'a.waktu as waktu_a',
                'b.id as id_b',
                'b.no_transaksi as no_b',
                'b.waktu as waktu_b',
                'a.total',
                'a.shift_id',
                DB::raw('ABS(TIMESTAMPDIFF(SECOND, a.waktu, b.waktu)) as selisih_detik')
            );

        if ($transaksiId !== null) {
            $query->where(function ($sub) use ($transaksiId) {
                $sub->where('a.id', $transaksiId)->orWhere('b.id', $transaksiId);
            });
        }

        return $query->orderByDesc('a.waktu')->limit(10)->get();
    }
}
