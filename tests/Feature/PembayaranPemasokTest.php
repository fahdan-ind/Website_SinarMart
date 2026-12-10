<?php

namespace Tests\Feature;

use App\Models\PembayaranPemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PembayaranPemasokTest extends TestCase
{
    use DatabaseTransactions;

    private function penerimaanDisetujui(): Penerimaan
    {
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();

        $response = $this->actingAs($gudang)->post('/penerimaan', [
            'no_faktur' => 'BAYAR-'.uniqid(),
            'pemasok_id' => 1,
            'status_bayar' => 'utang',
            'jatuh_tempo' => today()->addDays(10)->toDateString(),
            'items' => [
                [
                    'kode_barang' => 'B004',
                    'jumlah_faktur' => 10,
                    'jumlah_baik' => 10,
                    'jumlah_rusak' => 0,
                    'harga_beli' => 2000,
                ],
            ],
        ]);

        preg_match('/(\d+)$/', (string) $response->headers->get('Location'), $cocok);
        $penerimaan = Penerimaan::findOrFail((int) ($cocok[1] ?? 0));

        $this->actingAs($pemilik)->post("/penerimaan/{$penerimaan->id}/verifikasi", [
            'keputusan' => 'setuju',
        ]);

        return $penerimaan->fresh();
    }

    public function test_pembayaran_sebagian_dicatat_dan_status_menjadi_dibayar_sebagian(): void
    {
        $penerimaan = $this->penerimaanDisetujui();
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();

        $this->assertSame(20000.0, $penerimaan->totalFaktur());

        $this->actingAs($gudang)->post("/pembayaran-pemasok/{$penerimaan->id}", [
            'tanggal' => today()->toDateString(),
            'jumlah' => 5000,
            'metode' => 'transfer',
            'catatan' => 'Transfer BCA sebagian.',
        ])->assertRedirect(route('pembayaran.show', $penerimaan));

        $penerimaan->refresh()->load('pembayaran');

        $this->assertSame(5000.0, $penerimaan->totalDibayar());
        $this->assertSame(15000.0, $penerimaan->sisaUtang());
        $this->assertSame('Dibayar Sebagian', $penerimaan->statusPembayaran());
        $this->assertDatabaseHas('pembayaran_pemasok', [
            'penerimaan_id' => $penerimaan->id,
            'jumlah' => 5000,
        ]);
    }

    public function test_pembayaran_melebihi_sisa_utang_ditolak(): void
    {
        $penerimaan = $this->penerimaanDisetujui();
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();

        $this->actingAs($gudang)->post("/pembayaran-pemasok/{$penerimaan->id}", [
            'tanggal' => today()->toDateString(),
            'jumlah' => 999999,
            'metode' => 'tunai',
        ])->assertSessionHas('gagal');

        $this->assertSame(0, PembayaranPemasok::where('penerimaan_id', $penerimaan->id)->count());
    }

    public function test_pembayaran_penuh_mengubah_status_menjadi_lunas(): void
    {
        $penerimaan = $this->penerimaanDisetujui();
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();

        $this->actingAs($gudang)->post("/pembayaran-pemasok/{$penerimaan->id}", [
            'tanggal' => today()->toDateString(),
            'jumlah' => 20000,
            'metode' => 'transfer',
            'catatan' => 'Pelunasan penuh.',
        ]);

        $penerimaan->refresh()->load('pembayaran');

        $this->assertSame(0.0, $penerimaan->sisaUtang());
        $this->assertSame('Lunas', $penerimaan->statusPembayaran());
    }

    public function test_halaman_pembayaran_hanya_menampilkan_faktur_disetujui(): void
    {
        $penerimaan = $this->penerimaanDisetujui();
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();

        $this->actingAs($gudang)->get('/pembayaran-pemasok')
            ->assertOk()
            ->assertSee($penerimaan->no_faktur);
    }
}
