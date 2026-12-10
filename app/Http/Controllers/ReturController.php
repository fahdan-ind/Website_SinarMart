<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Retur;
use App\Models\Transaksi;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturController extends Controller
{
    public function index(Request $request)
    {
        $query = Retur::with(['transaksi', 'barang', 'disetujuiOleh']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('no_retur', 'like', "%{$q}%")
                    ->orWhereHas('transaksi', fn ($t) => $t->where('no_transaksi', 'like', "%{$q}%"));
            });
        }

        $retur = $query->orderByDesc('waktu')->paginate(10)->withQueryString();

        $ringkasan = [
            'menunggu' => Retur::where('status', 'menunggu')->count(),
            'disetujui' => Retur::where('status', 'disetujui')->count(),
            'ditolak' => Retur::where('status', 'ditolak')->count(),
            'nilai_layak' => (float) DB::table('retur as r')
                ->join('detail_transaksi as dt', function ($join) {
                    $join->on('dt.transaksi_id', '=', 'r.transaksi_id')
                        ->on('dt.kode_barang', '=', 'r.kode_barang');
                })
                ->where('r.status', 'disetujui')
                ->where('r.layak_jual', 1)
                ->sum(DB::raw('r.jumlah * dt.harga_satuan')),
        ];

        return view('retur.index', compact('retur', 'ringkasan'));
    }

    public function create(Request $request)
    {
        $transaksi = Transaksi::with(['detail.barang', 'shift.kasir'])
            ->where('status', 'lunas')
            ->whereDate('waktu', '>=', today()->subDays(2))
            ->orderByDesc('waktu')
            ->get();

        $transaksiTerpilih = null;
        if ($request->filled('transaksi_id')) {
            $transaksiTerpilih = $transaksi->firstWhere('id', (int) $request->transaksi_id);
        }

        $barang = Barang::orderBy('nama')->get();

        return view('retur.create', compact('transaksi', 'transaksiTerpilih', 'barang'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'no_transaksi' => ['required', 'string', 'max:50'],
            'kode_barang' => ['required', 'exists:barang,kode'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
            'tindakan' => ['required', 'in:uang_kembali,tukar_barang'],
            'layak_jual' => ['required', 'in:0,1'],
        ], [
            'no_transaksi.required' => 'Nomor transaksi wajib diisi.',
            'alasan.required' => 'Alasan retur wajib diisi.',
            'alasan.min' => 'Alasan retur minimal 5 karakter.',
        ]);

        try {
            $hasil = DB::select('CALL sp_ajukan_retur(?, ?, ?, ?, ?, ?, ?)', [
                $data['no_transaksi'],
                $data['kode_barang'],
                $data['jumlah'],
                $data['alasan'],
                $data['tindakan'],
                (int) $data['layak_jual'],
                auth()->id(),
            ]);
        } catch (\Throwable $e) {
            return back()->withInput()->with('gagal', 'Retur gagal diajukan: '.$e->getMessage());
        }

        $id = $hasil[0]->id ?? null;

        app(AuditService::class)->catat(
            'retur',
            'AJUKAN_RETUR',
            null,
            "no_transaksi={$data['no_transaksi']}; kode={$data['kode_barang']}; jumlah={$data['jumlah']}",
            $data['alasan']
        );

        return redirect()->route('retur.show', $id)->with('sukses', 'Retur berhasil diajukan dengan status menunggu persetujuan pemilik.');
    }

    public function show(Retur $retur)
    {
        $retur->load(['transaksi.detail.barang', 'transaksi.shift.kasir', 'barang', 'disetujuiOleh']);

        return view('retur.show', compact('retur'));
    }

    public function setujui(Request $request, Retur $retur)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($retur->status !== 'menunggu') {
            return back()->with('gagal', 'Retur ini sudah diproses sebelumnya.');
        }

        $setuju = $data['keputusan'] === 'setuju' ? 1 : 0;

        try {
            DB::select('CALL sp_setujui_retur(?, ?, ?)', [$retur->id, auth()->id(), $setuju]);
        } catch (\Throwable $e) {
            return back()->with('gagal', 'Retur gagal diproses: '.$e->getMessage());
        }

        if (! $setuju) {
            app(AuditService::class)->catat(
                'retur',
                'TOLAK_RETUR',
                "no_retur={$retur->no_retur}; status=menunggu",
                "no_retur={$retur->no_retur}; status=ditolak",
                $data['alasan'] ?: 'Retur ditolak pemilik'
            );
        }

        $pesan = $setuju
            ? 'Retur disetujui. Barang layak jual menambah stok; barang tidak layak jual dicatat sebagai stok rusak/kerugian.'
            : 'Retur ditolak. Stok tidak berubah.';

        return redirect()->route('retur.show', $retur)->with('sukses', $pesan);
    }
}
