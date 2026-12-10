<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Pemasok;
use App\Models\Pesanan;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PenerimaanController extends Controller
{
    public function index(Request $request)
    {
        $query = Penerimaan::with(['pemasok', 'detail', 'pembayaran'])->withCount('detail');

        if ($request->filled('status')) {
            $query->where('status_verifikasi', $request->status);
        }

        if ($request->filled('pemasok_id')) {
            $query->where('pemasok_id', $request->pemasok_id);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('no_faktur', 'like', "%{$q}%")
                    ->orWhereHas('pemasok', fn ($p) => $p->where('nama', 'like', "%{$q}%"));
            });
        }

        $penerimaan = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(10)->withQueryString();
        $pemasok = Pemasok::orderBy('nama')->get();
        $ringkasan = [
            'menunggu' => Penerimaan::where('status_verifikasi', 'menunggu')->count(),
            'disetujui' => Penerimaan::where('status_verifikasi', 'disetujui')->count(),
            'ditolak' => Penerimaan::where('status_verifikasi', 'ditolak')->count(),
            'nilai_menunggu' => (float) DB::table('detail_penerimaan as dp')
                ->join('penerimaan as p', 'p.id', '=', 'dp.penerimaan_id')
                ->where('p.status_verifikasi', 'menunggu')
                ->sum(DB::raw('dp.jumlah_faktur * dp.harga_beli')),
        ];

        return view('penerimaan.index', compact('penerimaan', 'pemasok', 'ringkasan'));
    }

    public function create(Request $request)
    {
        $pemasok = Pemasok::orderBy('nama')->get();
        $barang = Barang::where('aktif', 1)->orderBy('nama')->get();
        $pesanan = Pesanan::with(['pemasok', 'detail.barang'])
            ->whereIn('status', ['dikirim', 'dikonfirmasi'])
            ->orderByDesc('tanggal')
            ->get();

        $pesananTerpilih = null;
        if ($request->filled('pesanan_id')) {
            $pesananTerpilih = Pesanan::with('detail.barang')->find($request->pesanan_id);
        }

        return view('penerimaan.create', compact('pemasok', 'barang', 'pesanan', 'pesananTerpilih'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'no_faktur' => ['required', 'string', 'max:50', Rule::unique('penerimaan', 'no_faktur')],
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'status_bayar' => ['required', 'in:tunai,utang'],
            'jatuh_tempo' => ['nullable', 'required_if:status_bayar,utang', 'date', 'after_or_equal:today'],
            'pesanan_id' => ['nullable', 'exists:pesanan,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode_barang' => ['required', 'exists:barang,kode'],
            'items.*.jumlah_faktur' => ['required', 'integer', 'min:1'],
            'items.*.jumlah_baik' => ['required', 'integer', 'min:0'],
            'items.*.jumlah_rusak' => ['required', 'integer', 'min:0'],
            'items.*.harga_beli' => ['nullable', 'numeric', 'min:0'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'no_faktur.unique' => 'Nomor faktur sudah pernah dicatat.',
            'jatuh_tempo.required_if' => 'Jatuh tempo wajib diisi untuk pembelian utang.',
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.*.kode_barang.exists' => 'Kode barang tidak ditemukan.',
            'items.*.jumlah_faktur.min' => 'Jumlah faktur minimal 1.',
        ]);

        $items = collect($data['items'])->map(function ($item) {
            return [
                'kode' => $item['kode_barang'],
                'jumlah_faktur' => (int) $item['jumlah_faktur'],
                'jumlah_baik' => (int) $item['jumlah_baik'],
                'jumlah_rusak' => (int) $item['jumlah_rusak'],
                'harga_beli' => (float) ($item['harga_beli'] ?? 0),
                'catatan' => $item['catatan'] ?? '',
            ];
        });

        foreach ($items as $item) {
            if ($item['jumlah_baik'] + $item['jumlah_rusak'] !== $item['jumlah_faktur']) {
                throw ValidationException::withMessages([
                    'items' => "Jumlah baik + jumlah rusak untuk {$item['kode']} harus sama dengan jumlah faktur.",
                ]);
            }
        }

        if ($items->pluck('kode')->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Satu barang hanya boleh muncul satu kali dalam satu penerimaan.',
            ]);
        }

        try {
            $hasil = DB::select('CALL sp_catat_penerimaan(?, ?, ?, ?, ?, ?, ?)', [
                $data['no_faktur'],
                $data['pemasok_id'],
                json_encode($items->values()->all()),
                $data['status_bayar'],
                $data['status_bayar'] === 'utang' ? $data['jatuh_tempo'] : null,
                auth()->id(),
                $data['pesanan_id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return back()->withInput()->with('gagal', 'Penerimaan gagal dicatat: '.$e->getMessage());
        }

        $id = $hasil[0]->id ?? null;

        app(AuditService::class)->catat(
            'penerimaan',
            'CATAT_PENERIMAAN',
            null,
            "no_faktur={$data['no_faktur']}; pemasok_id={$data['pemasok_id']}; status=menunggu; item=".$items->count(),
            'Penerimaan dicatat admin gudang, menunggu verifikasi pemilik'
        );

        return redirect()->route('penerimaan.show', $id)
            ->with('sukses', 'Penerimaan dicatat dengan status menunggu verifikasi. Stok jual belum bertambah sampai pemilik menyetujui.');
    }

    public function show(Penerimaan $penerimaan)
    {
        $penerimaan->load([
            'pemasok',
            'detail.barang',
            'dibuatOleh',
            'diverifikasiOleh',
            'pesanan',
            'pembayaran.dibuatOleh',
        ]);

        return view('penerimaan.show', compact('penerimaan'));
    }

    public function verifikasi(Request $request, Penerimaan $penerimaan)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($penerimaan->status_verifikasi !== 'menunggu') {
            return back()->with('gagal', 'Penerimaan ini sudah diverifikasi sebelumnya.');
        }

        $setuju = $data['keputusan'] === 'setuju' ? 1 : 0;

        try {
            DB::select('CALL sp_verifikasi_penerimaan(?, ?, ?)', [
                $penerimaan->id,
                auth()->id(),
                $setuju,
            ]);
        } catch (\Throwable $e) {
            return back()->with('gagal', 'Verifikasi gagal: '.$e->getMessage());
        }

        if (! $setuju) {
            app(AuditService::class)->catat(
                'penerimaan',
                'TOLAK_PENERIMAAN',
                'status=menunggu',
                'status=ditolak',
                $data['alasan'] ?: 'Penerimaan ditolak pemilik'
            );
        }

        $pesan = $setuju
            ? 'Penerimaan disetujui. Stok bertambah hanya sebesar jumlah barang baik; jumlah rusak dicatat sebagai stok rusak/kerugian.'
            : 'Penerimaan ditolak. Stok tidak berubah.';

        return redirect()->route('penerimaan.show', $penerimaan)->with('sukses', $pesan);
    }

    public function keputusanRusak(Request $request, Penerimaan $penerimaan, int $detail)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:dikembalikan,dibuang,dijual_murah'],
        ]);

        $detailModel = $penerimaan->detail()->whereKey($detail)->firstOrFail();

        try {
            DB::select('CALL sp_putuskan_barang_rusak(?, ?, ?)', [
                $detailModel->id,
                auth()->id(),
                $data['keputusan'],
            ]);
        } catch (\Throwable $e) {
            return back()->with('gagal', 'Keputusan barang rusak gagal disimpan: '.$e->getMessage());
        }

        return back()->with('sukses', 'Keputusan pemilik atas barang rusak berhasil dicatat pada jejak perubahan.');
    }
}
