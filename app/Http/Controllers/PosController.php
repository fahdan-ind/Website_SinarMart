<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function create(Request $request)
    {
        $shift = $this->shiftAktif($request);

        if (! $shift) {
            return redirect()->route('shift.buka')
                ->with('info', 'Buka shift terlebih dahulu sebelum mencatat transaksi penjualan.');
        }

        $barang = Barang::aktif()
            ->with('hargaKhususAktif')
            ->orderBy('nama')
            ->get()
            ->map(function (Barang $b) {
                $b->harga_efektif = $b->hargaKhususAktif
                    ? (float) $b->hargaKhususAktif->harga_jual
                    : (float) $b->harga_jual;

                return $b;
            });

        return view('kasir.pos', compact('shift', 'barang'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode' => ['required', 'exists:barang,kode'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'metode' => ['required', 'in:tunai,qris,transfer'],
            'nominal_bayar' => ['required', 'numeric', 'min:0'],
            'bukti_bayar' => ['nullable', 'string', 'max:255', 'required_if:metode,qris,transfer'],
        ], [
            'items.required' => 'Keranjang masih kosong. Tambahkan minimal satu barang.',
            'items.min' => 'Keranjang masih kosong. Tambahkan minimal satu barang.',
            'items.*.kode.exists' => 'Ada barang yang tidak ditemukan.',
            'items.*.jumlah.min' => 'Jumlah barang minimal 1.',
            'metode.required' => 'Pilih metode pembayaran.',
            'bukti_bayar.required_if' => 'Nomor bukti pembayaran wajib diisi untuk QRIS atau transfer.',
            'nominal_bayar.required' => 'Nominal pembayaran wajib diisi.',
        ]);

        $shift = $this->shiftAktif($request);

        if (! $shift) {
            return redirect()->route('shift.buka')
                ->with('gagal', 'Shift Anda sudah ditutup. Buka shift baru sebelum mencatat transaksi.');
        }

        $items = collect($data['items'])
            ->groupBy(fn ($item) => $item['kode'])
            ->map(fn ($group, $kode) => [
                'kode' => $kode,
                'jumlah' => (int) $group->sum('jumlah'),
            ])
            ->values();

        $barang = Barang::whereIn('kode', $items->pluck('kode'))
            ->with('hargaKhususAktif')
            ->get()
            ->keyBy('kode');

        $subtotal = 0.0;

        foreach ($items as $item) {
            $b = $barang[$item['kode']] ?? null;

            if (! $b || ! $b->aktif) {
                throw ValidationException::withMessages([
                    'items' => "Barang {$item['kode']} tidak ditemukan atau sudah tidak aktif.",
                ]);
            }

            if ($b->stok < $item['jumlah']) {
                throw ValidationException::withMessages([
                    'items' => "Stok {$b->nama} tidak cukup. Tersedia {$b->stok}, diminta {$item['jumlah']}.",
                ]);
            }

            $harga = $b->hargaKhususAktif ? (float) $b->hargaKhususAktif->harga_jual : (float) $b->harga_jual;
            $subtotal += $harga * $item['jumlah'];
        }

        $diskonOtomatis = $subtotal > 100000 ? round($subtotal * 0.05, 2) : 0.0;
        $total = $subtotal - $diskonOtomatis;

        $nominal = $data['metode'] === 'tunai' ? (float) $data['nominal_bayar'] : $total;

        if ($data['metode'] === 'tunai' && $nominal < $total) {
            throw ValidationException::withMessages([
                'nominal_bayar' => 'Nominal pembayaran tunai kurang dari total belanja ('.rupiah($total).').',
            ]);
        }

        if ($data['metode'] !== 'tunai' && $nominal < $total) {
            throw ValidationException::withMessages([
                'items' => 'Total transaksi berubah. Muat ulang halaman lalu coba lagi.',
            ]);
        }

        $kunci = (string) Str::uuid();

        try {
            $hasil = DB::select('CALL sp_simpan_transaksi_multi(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $kunci,
                $shift->id,
                json_encode($items->all()),
                $nominal,
                $data['metode'],
                $data['metode'] === 'tunai' ? null : ($data['bukti_bayar'] ?? null),
                0,
                null,
                0,
                now(),
            ]);
        } catch (\Throwable $e) {
            return back()->withInput()->with('gagal', 'Transaksi gagal disimpan: '.$e->getMessage());
        }

        $id = $hasil[0]->id ?? null;
        $transaksi = $id ? Transaksi::find($id) : null;

        if (! $transaksi) {
            return redirect()->route('transaksi.index')
                ->with('gagal', 'Transaksi tersimpan tetapi data tidak dapat dibaca. Periksa riwayat transaksi.');
        }

        app(AuditService::class)->catat(
            'transaksi',
            'SIMPAN_TRANSAKSI',
            null,
            "no_transaksi={$transaksi->no_transaksi}; total={$transaksi->total}; metode={$transaksi->metode}; shift_id={$shift->id}",
            'Transaksi penjualan dibuat kasir melalui POS'
        );

        $pesan = "Transaksi {$transaksi->no_transaksi} berhasil disimpan.";
        if ($transaksi->metode === 'tunai') {
            $pesan .= ' Kembalian '.rupiah($transaksi->kembalian).'.';
        }

        return redirect()->route('transaksi.show', $transaksi)
            ->with('sukses', $pesan)
            ->with('transaksi_baru', true);
    }

    private function shiftAktif(Request $request): ?Shift
    {
        return Shift::where('kasir_id', $request->user()->id)
            ->whereNull('waktu_tutup')
            ->where('terkunci', 0)
            ->orderByDesc('waktu_buka')
            ->first();
    }
}
