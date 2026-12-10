<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\HargaKhusus;
use App\Models\JejakPerubahan;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $query = Barang::query();

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('kode', 'like', "%{$q}%")
                    ->orWhere('nama', 'like', "%{$q}%")
                    ->orWhere('kategori', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('aktif', $request->status === 'aktif' ? 1 : 0);
        }

        if ($request->filled('stok') && $request->stok === 'menipis') {
            $query->whereColumn('stok', '<=', 'stok_minimum')->where('aktif', 1);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $barang = $query->orderBy('kode')->paginate(12)->withQueryString();
        $kategori = Barang::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');
        $ringkasan = [
            'total' => Barang::count(),
            'aktif' => Barang::where('aktif', 1)->count(),
            'nonaktif' => Barang::where('aktif', 0)->count(),
            'menipis' => Barang::stokMenipis()->count(),
            'nilai_stok' => (float) Barang::where('aktif', 1)->sum(DB::raw('stok * harga_beli')),
        ];

        return view('barang.index', compact('barang', 'kategori', 'ringkasan'));
    }

    public function create()
    {
        return view('barang.form', [
            'barang' => new Barang(['aktif' => true, 'stok' => 0, 'stok_minimum' => 0]),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['aktif'] = 1;

        $barang = Barang::create($data);

        app(AuditService::class)->catat(
            'barang',
            'TAMBAH_BARANG',
            null,
            "kode={$barang->kode}; nama={$barang->nama}; harga_beli={$barang->harga_beli}; harga_jual={$barang->harga_jual}; stok={$barang->stok}",
            'Pendaftaran barang baru'
        );

        return redirect()->route('barang.show', $barang)->with('sukses', 'Barang baru berhasil ditambahkan.');
    }

    public function show(Barang $barang)
    {
        $barang->load(['hargaKhusus' => fn ($q) => $q->orderByDesc('waktu')]);
        $hargaAktif = $barang->hargaKhusus->firstWhere('aktif', 1);
        $jejak = JejakPerubahan::with('pengguna')
            ->where('tabel', 'barang')
            ->where(function ($q) use ($barang) {
                $q->where('nilai_lama', 'like', "%kode={$barang->kode}%")
                    ->orWhere('nilai_baru', 'like', "%kode={$barang->kode}%");
            })
            ->orderByDesc('waktu')
            ->limit(10)
            ->get();

        return view('barang.show', compact('barang', 'hargaAktif', 'jejak'));
    }

    public function edit(Barang $barang)
    {
        return view('barang.form', [
            'barang' => $barang,
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Barang $barang)
    {
        $data = $this->validated($request, $barang->kode);
        $alasan = trim((string) $request->input('alasan_perubahan', '')) ?: 'Perubahan data barang oleh '.auth()->user()->nama;

        $lama = $barang->replicate();
        $lama->setRawAttributes($barang->getOriginal(), true);

        $this->setAuditContext($alasan);
        $barang->fill($data)->save();

        $perubahanHarga = (float) $lama->harga_beli !== (float) $barang->harga_beli
            || (float) $lama->harga_jual !== (float) $barang->harga_jual;

        if (! $perubahanHarga) {
            app(AuditService::class)->catat(
                'barang',
                'UBAH_BARANG',
                "kode={$lama->kode}; nama={$lama->nama}; kategori={$lama->kategori}; stok_minimum={$lama->stok_minimum}",
                "kode={$barang->kode}; nama={$barang->nama}; kategori={$barang->kategori}; stok_minimum={$barang->stok_minimum}",
                $alasan
            );
        }

        return redirect()->route('barang.show', $barang)->with('sukses', 'Data barang berhasil diperbarui.');
    }

    public function toggleAktif(Barang $barang)
    {
        try {
            DB::select('CALL sp_set_status_barang(?, ?, ?)', [
                $barang->kode,
                $barang->aktif ? 0 : 1,
                auth()->id(),
            ]);
        } catch (\Throwable $e) {
            return back()->with('gagal', 'Gagal mengubah status barang: '.$e->getMessage());
        }

        $status = $barang->fresh()->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('sukses', "Barang {$barang->kode} berhasil {$status}. Data tidak dihapus agar riwayat transaksi tetap utuh.");
    }

    public function setHargaKhusus(Request $request, Barang $barang)
    {
        $data = $request->validate([
            'harga_jual' => ['required', 'numeric', 'min:1', 'lt:'.$barang->harga_beli],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'harga_jual.lt' => 'Harga khusus harus lebih rendah dari harga beli.',
            'harga_jual.required' => 'Harga khusus wajib diisi.',
            'alasan.required' => 'Alasan persetujuan wajib diisi.',
            'alasan.min' => 'Alasan persetujuan minimal 5 karakter.',
        ]);

        try {
            $hasil = DB::select('CALL sp_setujui_harga_khusus(?, ?, ?, ?)', [
                $barang->kode,
                $data['harga_jual'],
                auth()->id(),
                $data['alasan'],
            ]);
        } catch (\Throwable $e) {
            return back()->with('gagal', 'Harga khusus gagal disimpan: '.$e->getMessage());
        }

        app(AuditService::class)->catat(
            'harga_khusus',
            'SETUJU_HARGA_KHUSUS',
            'harga_jual normal='.$barang->harga_jual.'; harga_beli='.$barang->harga_beli,
            'harga_khusus='.$data['harga_jual'].'; kode='.$barang->kode,
            $data['alasan']
        );

        return back()->with('sukses', 'Harga khusus berhasil disetujui pemilik dan akan dipakai sebagai harga efektif.');
    }

    private function validated(Request $request, ?string $kodeLama = null): array
    {
        $data = $request->validate([
            'kode' => [
                'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('barang', 'kode')->ignore($kodeLama, 'kode'),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:50'],
            'satuan' => ['required', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0', 'gte:harga_beli'],
            'stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
        ], [
            'kode.required' => 'Kode barang wajib diisi.',
            'kode.unique' => 'Kode barang sudah dipakai. Setiap barang harus memiliki kode unik.',
            'kode.regex' => 'Kode hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'harga_jual.gte' => 'Harga jual tidak boleh lebih rendah dari harga beli. Pemilik dapat memakai menu Harga Khusus untuk pengecualian.',
            'stok.min' => 'Stok tidak boleh negatif.',
        ]);

        $data['kode'] = strtoupper(trim($data['kode']));
        $data['nama'] = trim($data['nama']);

        if ($kodeLama !== null && $data['kode'] !== $kodeLama && Barang::whereKey($data['kode'])->exists()) {
            throw ValidationException::withMessages(['kode' => 'Kode barang sudah dipakai.']);
        }

        return $data;
    }

    private function setAuditContext(string $alasan): void
    {
        DB::statement('SET @pengguna_id = '.(int) auth()->id());
        DB::statement('SET @alasan_perubahan = '.DB::getPdo()->quote($alasan));
    }
}
