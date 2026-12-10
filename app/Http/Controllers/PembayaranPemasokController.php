<?php

namespace App\Http\Controllers;

use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembayaranPemasokController extends Controller
{
    public function index(Request $request)
    {
        $query = Penerimaan::with(['pemasok', 'pembayaran', 'detail'])
            ->where('status_verifikasi', 'disetujui');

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

        $penerimaan = $query->orderBy('jatuh_tempo')->orderByDesc('tanggal')->get();
        $pemasok = Pemasok::orderBy('nama')->get();

        $semua = $penerimaan;
        $ringkasan = [
            'total_utang' => (float) $semua->sum(fn ($p) => $p->totalFaktur()),
            'total_dibayar' => (float) $semua->sum(fn ($p) => $p->totalDibayar()),
            'sisa' => (float) $semua->sum(fn ($p) => $p->sisaUtang()),
            'jatuh_tempo_dekat' => $semua->filter(fn ($p) => $p->status_bayar === 'utang' && $p->sisaUtang() > 0 && $p->jatuh_tempo && $p->jatuh_tempo->lte(today()->addDays(7)))->count(),
        ];

        $perPemasok = $semua->groupBy(fn ($p) => $p->pemasok->nama ?? 'Tanpa Pemasok');

        return view('pembayaran.index', compact('penerimaan', 'pemasok', 'ringkasan', 'perPemasok'));
    }

    public function show(Penerimaan $penerimaan)
    {
        $penerimaan->load(['pemasok', 'detail.barang', 'pembayaran.dibuatOleh', 'diverifikasiOleh']);

        return view('pembayaran.show', compact('penerimaan'));
    }

    public function store(Request $request, Penerimaan $penerimaan)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'min:1'],
            'metode' => ['required', 'in:tunai,transfer'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'jumlah.required' => 'Jumlah pembayaran wajib diisi.',
            'jumlah.min' => 'Jumlah pembayaran harus lebih dari 0.',
        ]);

        $penerimaan->load(['pembayaran', 'detail']);

        $sisa = $penerimaan->sisaUtang();

        if ($sisa <= 0) {
            return back()->with('gagal', 'Tidak ada sisa utang pada penerimaan ini.');
        }

        if ((float) $data['jumlah'] > $sisa + 0.009) {
            return back()->withInput()->with('gagal', 'Jumlah pembayaran melebihi sisa utang Rp '.number_format($sisa, 0, ',', '.'));
        }

        try {
            DB::select('CALL sp_catat_pembayaran_pemasok(?, ?, ?, ?, ?, ?)', [
                $penerimaan->id,
                $data['tanggal'],
                $data['jumlah'],
                $data['metode'],
                auth()->id(),
                $data['catatan'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return back()->withInput()->with('gagal', 'Pembayaran gagal dicatat: '.$e->getMessage());
        }

        $penerimaan->refresh()->load(['pembayaran', 'detail']);
        $lunas = $penerimaan->sisaUtang() <= 0.009;

        app(AuditService::class)->catat(
            'penerimaan',
            $lunas ? 'PELUNASAN_UTANG' : 'BAYAR_PEMASOK',
            'sisa_utang_sebelum='.$sisa,
            'dibayar='.$data['jumlah'].'; sisa_utang_setelah='.$penerimaan->sisaUtang().'; status='.($lunas ? 'LUNAS' : 'BELUM LUNAS'),
            $data['catatan'] ?: 'Pembayaran ke pemasok dicatat'
        );

        $pesan = $lunas
            ? 'Pembayaran dicatat. Utang pemasok untuk faktur ini sudah LUNAS dan perubahan status tercatat pada jejak perubahan.'
            : 'Pembayaran sebagian dicatat. Sisa utang diperbarui.';

        return redirect()->route('pembayaran.show', $penerimaan)->with('sukses', $pesan);
    }
}
