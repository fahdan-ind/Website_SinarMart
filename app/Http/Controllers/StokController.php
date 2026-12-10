<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokController extends Controller
{
    public function index(Request $request)
    {
        $query = Barang::query();

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('kode', 'like', "%{$q}%")->orWhere('nama', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status') && $request->status === 'menipis') {
            $query->whereColumn('stok', '<=', 'stok_minimum')->where('aktif', 1);
        }

        if ($request->filled('status') && $request->status === 'habis') {
            $query->where('stok', 0)->where('aktif', 1);
        }

        if ($request->filled('status') && $request->status === 'rusak') {
            $query->where('stok_rusak', '>', 0);
        }

        $barang = $query->orderByRaw('CASE WHEN aktif = 1 AND stok <= stok_minimum THEN 0 ELSE 1 END')
            ->orderBy('stok')
            ->paginate(15)
            ->withQueryString();

        $ringkasan = [
            'jenis' => Barang::where('aktif', 1)->count(),
            'menipis' => Barang::stokMenipis()->count(),
            'habis' => Barang::where('aktif', 1)->where('stok', 0)->count(),
            'rusak' => (int) Barang::sum('stok_rusak'),
            'nilai' => (float) Barang::where('aktif', 1)->sum(DB::raw('stok * harga_beli')),
        ];

        return view('stok.index', compact('barang', 'ringkasan'));
    }

    public function penyesuaian(Request $request, Barang $barang)
    {
        $data = $request->validate([
            'stok_baru' => ['required', 'integer', 'min:0'],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'stok_baru.required' => 'Stok baru wajib diisi.',
            'stok_baru.min' => 'Stok tidak boleh negatif.',
            'alasan.required' => 'Alasan penyesuaian wajib diisi agar perubahan dapat diaudit.',
            'alasan.min' => 'Alasan minimal 5 karakter.',
        ]);

        $lama = $barang->stok;

        if ((int) $data['stok_baru'] === (int) $lama) {
            return back()->with('info', 'Stok tidak berubah.');
        }

        $barang->update(['stok' => $data['stok_baru']]);

        app(AuditService::class)->catat(
            'barang',
            'PENYESUAIAN_STOK',
            "kode={$barang->kode}; stok={$lama}",
            "kode={$barang->kode}; stok={$data['stok_baru']}",
            $data['alasan']
        );

        return back()->with('sukses', "Stok {$barang->kode} disesuaikan dari {$lama} menjadi {$data['stok_baru']} dan tercatat pada jejak perubahan.");
    }
}
