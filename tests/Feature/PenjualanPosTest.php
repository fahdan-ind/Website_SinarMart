<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenjualanPosTest extends TestCase
{
    use DatabaseTransactions;

    private function kasir(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Kasir Uji',
            'username' => 'kasir_'.uniqid(),
            'password_hash' => Hash::make('rahasia123'),
            'peran' => 'kasir',
            'aktif' => 1,
        ]);
    }

    private function shift(Pengguna $kasir, float $modal = 100000): Shift
    {
        return Shift::create([
            'kasir_id' => $kasir->id,
            'waktu_buka' => now(),
            'modal_awal' => $modal,
            'terkunci' => 0,
        ]);
    }

    public function test_kasir_dapat_membuka_halaman_pos(): void
    {
        $kasir = $this->kasir();
        $this->shift($kasir);

        $this->actingAs($kasir)->get('/kasir/transaksi/baru')
            ->assertOk()
            ->assertSee('Transaksi Penjualan Baru')
            ->assertSee('Keranjang');
    }

    public function test_kasir_tanpa_shift_dialihkan_untuk_membuka_shift(): void
    {
        $kasir = $this->kasir();

        $this->actingAs($kasir)->get('/kasir/transaksi/baru')
            ->assertRedirect('/shift/buka');
    }

    public function test_transaksi_tunai_tersimpan_dan_stok_berkurang(): void
    {
        $kasir = $this->kasir();
        $shift = $this->shift($kasir);
        $stokAwal = (int) Barang::findOrFail('B003')->stok;

        $response = $this->actingAs($kasir)->post('/kasir/transaksi', [
            'metode' => 'tunai',
            'nominal_bayar' => 50000,
            'items' => [
                ['kode' => 'B003', 'jumlah' => 2],
            ],
        ]);

        $transaksi = Transaksi::orderByDesc('id')->first();

        $this->assertNotNull($transaksi);
        $response->assertRedirect(route('transaksi.show', $transaksi));
        $this->assertSame($shift->id, (int) $transaksi->shift_id);
        $this->assertSame('tunai', $transaksi->metode);
        $this->assertSame(10000.0, (float) $transaksi->total);
        $this->assertSame(40000.0, (float) $transaksi->kembalian);
        $this->assertSame($stokAwal - 2, (int) Barang::findOrFail('B003')->stok);
    }

    public function test_transaksi_non_tunai_wajib_memiliki_bukti_bayar(): void
    {
        $kasir = $this->kasir();
        $this->shift($kasir);

        $jumlahAwal = Transaksi::count();

        $this->actingAs($kasir)->post('/kasir/transaksi', [
            'metode' => 'qris',
            'nominal_bayar' => 5000,
            'items' => [
                ['kode' => 'B003', 'jumlah' => 1],
            ],
        ])->assertSessionHasErrors('bukti_bayar');

        $this->assertSame($jumlahAwal, Transaksi::count());
    }

    public function test_transaksi_dengan_stok_tidak_cukup_ditolak(): void
    {
        $kasir = $this->kasir();
        $this->shift($kasir);

        $stokAwal = (int) Barang::findOrFail('B001')->stok;

        $this->actingAs($kasir)->post('/kasir/transaksi', [
            'metode' => 'tunai',
            'nominal_bayar' => 99999999,
            'items' => [
                ['kode' => 'B001', 'jumlah' => 99999],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertSame($stokAwal, (int) Barang::findOrFail('B001')->stok);
    }

    public function test_diskon_otomatis_lima_persen_untuk_belanja_di_atas_seratus_ribu(): void
    {
        $kasir = $this->kasir();
        $this->shift($kasir);
        $harga = (float) Barang::findOrFail('B001')->harga_jual;

        $this->actingAs($kasir)->post('/kasir/transaksi', [
            'metode' => 'tunai',
            'nominal_bayar' => 200000,
            'items' => [
                ['kode' => 'B001', 'jumlah' => 2],
            ],
        ]);

        $transaksi = Transaksi::orderByDesc('id')->first();

        $subtotal = $harga * 2;
        $this->assertGreaterThan(100000, $subtotal);
        $this->assertSame(round($subtotal * 0.05, 2), (float) $transaksi->diskon);
        $this->assertSame(round($subtotal * 0.95, 2), (float) $transaksi->total);
    }
}
