<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $query = Shift::with('kasir')->withCount('transaksi');

        if ($request->user()->isKasir()) {
            $query->where('kasir_id', $request->user()->id);
        }

        if ($request->filled('status') && $request->status === 'terbuka') {
            $query->whereNull('waktu_tutup')->where('terkunci', 0);
        }

        if ($request->filled('status') && $request->status === 'tertutup') {
            $query->whereNotNull('waktu_tutup');
        }

        $shift = $query->orderByDesc('waktu_buka')->paginate(10)->withQueryString();

        $ringkasan = [
            'terbuka' => Shift::whereNull('waktu_tutup')->where('terkunci', 0)->count(),
            'tertutup' => Shift::whereNotNull('waktu_tutup')->count(),
            'selisih' => (float) Shift::whereNotNull('selisih')->sum('selisih'),
        ];

        return view('shift.index', compact('shift', 'ringkasan'));
    }

    public function show(Request $request, Shift $shift)
    {
        if ($request->user()->isKasir() && $shift->kasir_id !== $request->user()->id) {
            abort(403, 'Kasir hanya dapat melihat shift miliknya sendiri.');
        }

        $shift->load(['kasir', 'transaksi' => fn ($q) => $q->orderByDesc('waktu'), 'transaksi.detail']);

        $totalTunai = (float) $shift->transaksi->where('status', 'lunas')->where('metode', 'tunai')->sum('total');
        $totalQris = (float) $shift->transaksi->where('status', 'lunas')->where('metode', 'qris')->sum('total');
        $totalTransfer = (float) $shift->transaksi->where('status', 'lunas')->where('metode', 'transfer')->sum('total');
        $jumlahTransaksi = $shift->transaksi->where('status', 'lunas')->count();
        $uangSeharusnya = (float) $shift->modal_awal + $totalTunai;

        $pendingOutbox = DB::table('outbox_transaksi as o')
            ->join('transaksi as t', 't.id', '=', 'o.transaksi_id')
            ->where('t.shift_id', $shift->id)
            ->whereIn('o.status', ['pending', 'gagal'])
            ->count();

        return view('shift.show', compact(
            'shift',
            'totalTunai',
            'totalQris',
            'totalTransfer',
            'jumlahTransaksi',
            'uangSeharusnya',
            'pendingOutbox'
        ));
    }

    public function buka(Request $request)
    {
        if ($request->user()->isKasir()) {
            $terbuka = Shift::where('kasir_id', $request->user()->id)
                ->whereNull('waktu_tutup')->where('terkunci', 0)->first();
        } else {
            $terbuka = null;
        }

        return view('shift.buka', compact('terbuka'));
    }

    public function bukaStore(Request $request)
    {
        $data = $request->validate([
            'modal_awal' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'modal_awal.required' => 'Modal awal laci wajib diisi.',
            'modal_awal.min' => 'Modal awal tidak boleh negatif.',
        ]);

        $sudahAda = Shift::where('kasir_id', $request->user()->id)
            ->whereNull('waktu_tutup')->where('terkunci', 0)->exists();

        if ($sudahAda) {
            return back()->with('gagal', 'Anda masih memiliki shift terbuka. Tutup shift tersebut sebelum membuka shift baru (aturan bisnis 9).');
        }

        try {
            $shift = Shift::create([
                'kasir_id' => $request->user()->id,
                'waktu_buka' => now(),
                'modal_awal' => $data['modal_awal'],
                'terkunci' => 0,
            ]);
        } catch (\Throwable $e) {
            return back()->with('gagal', 'Shift gagal dibuka: '.$e->getMessage());
        }

        app(AuditService::class)->catat(
            'shift',
            'BUKA_SHIFT',
            null,
            "shift_id={$shift->id}; modal_awal={$shift->modal_awal}",
            $data['catatan'] ?? 'Kasir membuka shift'
        );

        return redirect()->route('shift.show', $shift)->with('sukses', 'Shift berhasil dibuka. Modal awal laci dicatat.');
    }

    public function tutup(Request $request, Shift $shift)
    {
        if ($request->user()->isKasir() && $shift->kasir_id !== $request->user()->id) {
            abort(403, 'Kasir hanya dapat menutup shift miliknya sendiri.');
        }

        if (! $shift->isTerbuka()) {
            return back()->with('gagal', 'Shift ini sudah ditutup atau terkunci.');
        }

        $data = $request->validate([
            'uang_fisik' => ['required', 'numeric', 'min:0'],
            'catatan_klarifikasi' => ['nullable', 'string', 'max:1000'],
        ], [
            'uang_fisik.required' => 'Uang fisik di laci wajib dihitung dan diisi.',
            'uang_fisik.min' => 'Uang fisik tidak boleh negatif.',
        ]);

        try {
            $hasil = DB::select('CALL sp_tutup_shift_v2(?, ?, ?, ?)', [
                $shift->id,
                $data['uang_fisik'],
                now(),
                $data['catatan_klarifikasi'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return back()->withInput()->with('gagal', 'Shift gagal ditutup: '.$e->getMessage());
        }

        $rekap = $hasil[0] ?? null;

        app(AuditService::class)->catat(
            'shift',
            'TUTUP_SHIFT',
            'status=terbuka',
            'shift_id='.$shift->id.'; uang_fisik='.$data['uang_fisik'].'; selisih='.($rekap->selisih ?? $shift->fresh()->selisih),
            $data['catatan_klarifikasi'] ?? 'Kasir menutup shift'
        );

        return redirect()->route('shift.show', $shift)->with('sukses', 'Shift ditutup dan rekap dikunci. Selisih serta catatan klarifikasi tersimpan.');
    }
}
