<?php

namespace App\Http\Controllers;

use App\Models\Penerimaan;
use App\Models\Pesanan;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PemasokPortalController extends Controller
{
    public function dashboard(Request $request)
    {
        $pemasok = $this->pemasok($request);

        $pesanan = Pesanan::with(['detail'])
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('tanggal')
            ->limit(8)
            ->get();

        $penerimaan = Penerimaan::with(['detail'])
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('tanggal')
            ->limit(8)
            ->get();

        $ringkasan = [
            'pesanan_dikirim' => Pesanan::where('pemasok_id', $pemasok->id)->where('status', 'dikirim')->count(),
            'pesanan_dikonfirmasi' => Pesanan::where('pemasok_id', $pemasok->id)->where('status', 'dikonfirmasi')->count(),
            'penerimaan_menunggu' => Penerimaan::where('pemasok_id', $pemasok->id)->where('status_verifikasi', 'menunggu')->count(),
            'penerimaan_disetujui' => Penerimaan::where('pemasok_id', $pemasok->id)->where('status_verifikasi', 'disetujui')->count(),
        ];

        $penerimaanLengkap = Penerimaan::with(['pembayaran', 'detail'])
            ->where('pemasok_id', $pemasok->id)
            ->where('status_verifikasi', 'disetujui')
            ->get();
        $ringkasan['sisa_utang'] = (float) $penerimaanLengkap->sum(fn ($p) => $p->sisaUtang());
        $ringkasan['total_faktur'] = (float) $penerimaanLengkap->sum(fn ($p) => $p->totalFaktur());

        return view('pemasok.dashboard', compact('pemasok', 'pesanan', 'penerimaan', 'ringkasan'));
    }

    public function pesanan(Request $request)
    {
        $pemasok = $this->pemasok($request);
        $pesanan = Pesanan::with('detail.barang')
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('tanggal')
            ->paginate(10);

        return view('pemasok.pesanan', compact('pemasok', 'pesanan'));
    }

    public function pesananShow(Request $request, Pesanan $pesanan)
    {
        $pemasok = $this->pemasok($request);
        abort_unless($pesanan->pemasok_id === $pemasok->id, 403, 'Anda hanya dapat melihat pesanan milik sendiri.');

        $pesanan->load(['detail.barang', 'dibuatOleh']);

        return view('pemasok.pesanan-show', compact('pemasok', 'pesanan'));
    }

    public function konfirmasi(Request $request, Pesanan $pesanan)
    {
        $pemasok = $this->pemasok($request);
        abort_unless($pesanan->pemasok_id === $pemasok->id, 403, 'Anda hanya dapat mengonfirmasi pesanan milik sendiri.');

        if ($pesanan->status !== 'dikirim') {
            return back()->with('gagal', 'Pesanan ini tidak berada pada status dikirim.');
        }

        $pesanan->update([
            'status' => 'dikonfirmasi',
            'dikonfirmasi_pada' => now(),
        ]);

        app(AuditService::class)->catat(
            'pesanan',
            'KONFIRMASI_PENGIRIMAN_PEMASOK',
            'status=dikirim',
            'status=dikonfirmasi; no_pesanan='.$pesanan->no_pesanan,
            'Pemasok mengonfirmasi pengiriman barang'
        );

        return back()->with('sukses', 'Konfirmasi pengiriman berhasil. Admin gudang dapat mencocokkan barang dan faktur saat barang tiba.');
    }

    public function penerimaan(Request $request)
    {
        $pemasok = $this->pemasok($request);
        $penerimaan = Penerimaan::with(['detail.barang', 'pembayaran'])
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('tanggal')
            ->paginate(10);

        return view('pemasok.penerimaan', compact('pemasok', 'penerimaan'));
    }

    public function penerimaanShow(Request $request, Penerimaan $penerimaan)
    {
        $pemasok = $this->pemasok($request);
        abort_unless($penerimaan->pemasok_id === $pemasok->id, 403, 'Anda hanya dapat melihat penerimaan milik sendiri.');

        $penerimaan->load(['detail.barang', 'pembayaran.dibuatOleh']);

        return view('pemasok.penerimaan-show', compact('pemasok', 'penerimaan'));
    }

    public function pembayaran(Request $request)
    {
        $pemasok = $this->pemasok($request);
        $penerimaan = Penerimaan::with(['detail', 'pembayaran'])
            ->where('pemasok_id', $pemasok->id)
            ->where('status_verifikasi', 'disetujui')
            ->orderByDesc('tanggal')
            ->get();

        $ringkasan = [
            'total_faktur' => (float) $penerimaan->sum(fn ($p) => $p->totalFaktur()),
            'total_dibayar' => (float) $penerimaan->sum(fn ($p) => $p->totalDibayar()),
            'sisa' => (float) $penerimaan->sum(fn ($p) => $p->sisaUtang()),
        ];

        return view('pemasok.pembayaran', compact('pemasok', 'penerimaan', 'ringkasan'));
    }

    private function pemasok(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isPemasok() && $user->pemasok_id, 403, 'Akun ini tidak terhubung ke data pemasok.');

        return $user->pemasok;
    }
}
