<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Pesanan;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $query = Pesanan::with(['pemasok', 'detail', 'dibuatOleh']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('no_pesanan', 'like', "%{$q}%")
                    ->orWhereHas('pemasok', fn ($p) => $p->where('nama', 'like', "%{$q}%"));
            });
        }

        $pesanan = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(10)->withQueryString();
        $ringkasan = [
            'draft' => Pesanan::where('status', 'draft')->count(),
            'dikirim' => Pesanan::where('status', 'dikirim')->count(),
            'dikonfirmasi' => Pesanan::where('status', 'dikonfirmasi')->count(),
            'diterima' => Pesanan::where('status', 'diterima')->count(),
        ];

        return view('pesanan.index', compact('pesanan', 'ringkasan'));
    }

    public function create()
    {
        $pemasok = Pemasok::orderBy('nama')->get();
        $barang = Barang::where('aktif', 1)->orderBy('nama')->get();
        $stokMenipis = Barang::stokMenipis()->orderBy('stok')->get();

        return view('pesanan.create', compact('pemasok', 'barang', 'stokMenipis'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode_barang' => ['required', 'exists:barang,kode'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli' => ['nullable', 'numeric', 'min:0'],
        ], [
            'items.required' => 'Minimal satu barang harus dipesan.',
            'items.*.kode_barang.exists' => 'Kode barang tidak ditemukan.',
        ]);

        $items = collect($data['items'])->map(fn ($item) => [
            'kode' => $item['kode_barang'],
            'jumlah' => (int) $item['jumlah'],
            'harga_beli' => (float) ($item['harga_beli'] ?? 0),
        ]);

        if ($items->pluck('kode')->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Satu barang hanya boleh muncul satu kali dalam pesanan.',
            ]);
        }

        try {
            $hasil = DB::select('CALL sp_buat_pesanan(?, ?, ?, ?)', [
                $data['pemasok_id'],
                json_encode($items->values()->all()),
                auth()->id(),
                $data['catatan'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return back()->withInput()->with('gagal', 'Pesanan gagal dibuat: '.$e->getMessage());
        }

        $id = $hasil[0]->id ?? null;

        app(AuditService::class)->catat(
            'pesanan',
            'BUAT_PESANAN',
            null,
            "pemasok_id={$data['pemasok_id']}; item=".$items->count(),
            'Pesanan restok dibuat admin gudang'
        );

        return redirect()->route('pesanan.show', $id)->with('sukses', 'Pesanan berhasil dibuat. Kirim pesanan ke pemasok setelah diperiksa.');
    }

    public function show(Pesanan $pesanan)
    {
        $pesanan->load(['pemasok', 'detail.barang', 'dibuatOleh', 'penerimaan']);

        return view('pesanan.show', compact('pesanan'));
    }

    public function kirim(Pesanan $pesanan)
    {
        if ($pesanan->status !== 'draft') {
            return back()->with('gagal', 'Hanya pesanan berstatus draft yang dapat dikirim.');
        }

        try {
            DB::select('CALL sp_kirim_pesanan(?, ?)', [$pesanan->id, auth()->id()]);
        } catch (\Throwable $e) {
            return back()->with('gagal', 'Pesanan gagal dikirim: '.$e->getMessage());
        }

        app(AuditService::class)->catat(
            'pesanan',
            'KIRIM_PESANAN',
            'status=draft',
            'status=dikirim',
            'Pesanan dikirim ke pemasok'
        );

        return back()->with('sukses', 'Pesanan berhasil dikirim ke pemasok. Pemasok dapat mengonfirmasi pengiriman dari portalnya.');
    }
}
