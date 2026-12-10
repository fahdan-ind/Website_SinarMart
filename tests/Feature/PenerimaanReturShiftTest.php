<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenerimaanReturShiftTest extends TestCase
{
    use DatabaseTransactions;

    private function kasirDenganShift(float $modal = 100000): array
    {
        $kasir = Pengguna::create([
            'nama' => 'Kasir Uji',
            'username' => 'kasir_'.uniqid(),
            'password_hash' => Hash::make('rahasia123'),
            'peran' => 'kasir',
            'aktif' => 1,
        ]);

        $shift = Shift::create([
            'kasir_id' => $kasir->id,
            'waktu_buka' => now(),
            'modal_awal' => $modal,
            'terkunci' => 0,
        ]);

        return [$kasir, $shift];
    }

    private function idDariRedirect($response): int
    {
        $lokasi = $response->headers->get('Location');
        preg_match('/(\d+)$/', (string) $lokasi, $cocok);

        return (int) ($cocok[1] ?? 0);
    }

    public function test_penerimaan_baru_belum_menambah_stok_sampai_diverifikasi(): void
    {
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();
        $stokAwal = (int) Barang::findOrFail('B004')->stok;
        $rusakAwal = (int) Barang::findOrFail('B004')->stok_rusak;

        $response = $this->actingAs($gudang)->post('/penerimaan', [
            'no_faktur' => 'UJI-'.uniqid(),
            'pemasok_id' => 1,
            'status_bayar' => 'utang',
            'jatuh_tempo' => today()->addDays(14)->toDateString(),
            'items' => [
                [
                    'kode_barang' => 'B004',
                    'jumlah_faktur' => 10,
                    'jumlah_baik' => 8,
                    'jumlah_rusak' => 2,
                    'harga_beli' => 2000,
                ],
            ],
        ]);

        $penerimaan = Penerimaan::findOrFail($this->idDariRedirect($response));

        $this->assertSame('menunggu', $penerimaan->status_verifikasi);
        $this->assertSame($stokAwal, (int) Barang::findOrFail('B004')->stok);
        $this->assertSame($rusakAwal, (int) Barang::findOrFail('B004')->stok_rusak);
    }

    public function test_verifikasi_pemilik_hanya_menambah_stok_barang_baik(): void
    {
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();

        $response = $this->actingAs($gudang)->post('/penerimaan', [
            'no_faktur' => 'UJI-'.uniqid(),
            'pemasok_id' => 1,
            'status_bayar' => 'tunai',
            'items' => [
                [
                    'kode_barang' => 'B004',
                    'jumlah_faktur' => 10,
                    'jumlah_baik' => 7,
                    'jumlah_rusak' => 3,
                    'harga_beli' => 2000,
                ],
            ],
        ]);

        $penerimaan = Penerimaan::findOrFail($this->idDariRedirect($response));
        $stokAwal = (int) Barang::findOrFail('B004')->stok;
        $rusakAwal = (int) Barang::findOrFail('B004')->stok_rusak;

        $this->actingAs($pemilik)
            ->post("/penerimaan/{$penerimaan->id}/verifikasi", ['keputusan' => 'setuju'])
            ->assertRedirect(route('penerimaan.show', $penerimaan));

        $barang = Barang::findOrFail('B004');
        $this->assertSame($stokAwal + 7, (int) $barang->stok);
        $this->assertSame($rusakAwal + 3, (int) $barang->stok_rusak);
        $this->assertSame('disetujui', $penerimaan->fresh()->status_verifikasi);
    }

    public function test_retur_yang_disetujui_menambah_stok_barang_layak_jual(): void
    {
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();
        [$kasir] = $this->kasirDenganShift();

        $this->actingAs($kasir)->post('/kasir/transaksi', [
            'metode' => 'tunai',
            'nominal_bayar' => 10000,
            'items' => [['kode' => 'B003', 'jumlah' => 2]],
        ]);

        $transaksi = Transaksi::orderByDesc('id')->firstOrFail();
        $stokSetelahJual = (int) Barang::findOrFail('B003')->stok;

        $response = $this->actingAs($kasir)->post('/retur', [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => 'B003',
            'jumlah' => 1,
            'alasan' => 'Pelanggan mengembalikan satu botol, kemasan utuh.',
            'tindakan' => 'uang_kembali',
            'layak_jual' => 1,
        ]);

        $retur = Retur::findOrFail($this->idDariRedirect($response));
        $this->assertSame('menunggu', $retur->status);
        $this->assertSame($stokSetelahJual, (int) Barang::findOrFail('B003')->stok);

        $this->actingAs($pemilik)
            ->post("/retur/{$retur->id}/setujui", ['keputusan' => 'setuju'])
            ->assertRedirect(route('retur.show', $retur));

        $this->assertSame('disetujui', $retur->fresh()->status);
        $this->assertSame($stokSetelahJual + 1, (int) Barang::findOrFail('B003')->stok);
    }

    public function test_retur_tidak_layak_jual_menambah_stok_rusak(): void
    {
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();
        [$kasir] = $this->kasirDenganShift();

        $this->actingAs($kasir)->post('/kasir/transaksi', [
            'metode' => 'tunai',
            'nominal_bayar' => 10000,
            'items' => [['kode' => 'B003', 'jumlah' => 1]],
        ]);

        $transaksi = Transaksi::orderByDesc('id')->firstOrFail();
        $stokAwal = (int) Barang::findOrFail('B003')->stok;
        $rusakAwal = (int) Barang::findOrFail('B003')->stok_rusak;

        $response = $this->actingAs($kasir)->post('/retur', [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => 'B003',
            'jumlah' => 1,
            'alasan' => 'Botol pecah saat dibawa pulang pelanggan.',
            'tindakan' => 'uang_kembali',
            'layak_jual' => 0,
        ]);

        $retur = Retur::findOrFail($this->idDariRedirect($response));

        $this->actingAs($pemilik)->post("/retur/{$retur->id}/setujui", ['keputusan' => 'setuju']);

        $this->assertSame($stokAwal, (int) Barang::findOrFail('B003')->stok);
        $this->assertSame($rusakAwal + 1, (int) Barang::findOrFail('B003')->stok_rusak);
    }

    public function test_tutup_shift_menghitung_selisih_dan_mengunci_rekap(): void
    {
        [$kasir, $shift] = $this->kasirDenganShift(100000);

        $this->actingAs($kasir)->post('/kasir/transaksi', [
            'metode' => 'tunai',
            'nominal_bayar' => 10000,
            'items' => [['kode' => 'B003', 'jumlah' => 2]],
        ]);

        $uangFisik = 100000 + 10000 - 5000;

        $this->actingAs($kasir)->post("/shift/{$shift->id}/tutup", [
            'uang_fisik' => $uangFisik,
            'catatan_klarifikasi' => 'Uang kembalian kurang Rp 5.000.',
        ])->assertRedirect(route('shift.show', $shift));

        $shift->refresh();
        $this->assertNotNull($shift->waktu_tutup);
        $this->assertSame(1, (int) $shift->terkunci);
        $this->assertSame(-5000.0, (float) $shift->selisih);
        $this->assertSame('Uang kembalian kurang Rp 5.000.', $shift->catatan_klarifikasi);
    }

    public function test_shift_tertutup_tidak_dapat_ditutup_dua_kali(): void
    {
        [$kasir, $shift] = $this->kasirDenganShift(50000);

        $this->actingAs($kasir)->post("/shift/{$shift->id}/tutup", ['uang_fisik' => 50000]);
        $selisihPertama = (float) $shift->fresh()->selisih;

        $this->actingAs($kasir)
            ->post("/shift/{$shift->id}/tutup", ['uang_fisik' => 999999])
            ->assertSessionHas('gagal');

        $this->assertSame($selisihPertama, (float) $shift->fresh()->selisih);
    }
}
