<?php

namespace Tests\Feature;

use App\Models\Pemasok;
use App\Models\Pesanan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PemasokPortalTest extends TestCase
{
    use DatabaseTransactions;

    private function pemasokKedua(): array
    {
        $pemasok = Pemasok::create([
            'nama' => 'PT Uji Sejahtera',
            'kontak' => '081200000099',
        ]);

        $pengguna = Pengguna::create([
            'nama' => 'Pemasok Uji',
            'username' => 'pemasok_'.uniqid(),
            'password_hash' => Hash::make('rahasia123'),
            'peran' => 'pemasok',
            'pemasok_id' => $pemasok->id,
            'aktif' => 1,
        ]);

        return [$pemasok, $pengguna];
    }

    private function buatPesanan(int $pemasokId): Pesanan
    {
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();

        $response = $this->actingAs($gudang)->post('/pesanan', [
            'pemasok_id' => $pemasokId,
            'catatan' => 'Pesanan uji otomatis.',
            'items' => [
                ['kode_barang' => 'B004', 'jumlah' => 12, 'harga_beli' => 2000],
            ],
        ]);

        preg_match('/(\d+)$/', (string) $response->headers->get('Location'), $cocok);

        return Pesanan::findOrFail((int) ($cocok[1] ?? 0));
    }

    public function test_pemasok_tidak_dapat_membuka_modul_internal(): void
    {
        $pemasok = Pengguna::where('peran', 'pemasok')->firstOrFail();

        $this->actingAs($pemasok)->get('/barang')->assertForbidden();
        $this->actingAs($pemasok)->get('/penerimaan')->assertForbidden();
        $this->actingAs($pemasok)->get('/laporan')->assertForbidden();
    }

    public function test_pemasok_hanya_dapat_melihat_pesanan_miliknya_sendiri(): void
    {
        [$pemasokLain] = $this->pemasokKedua();
        $pesananLain = $this->buatPesanan($pemasokLain->id);
        $pemasokLogin = Pengguna::where('peran', 'pemasok')->firstOrFail();

        $this->actingAs($pemasokLogin)
            ->get("/pemasok/pesanan/{$pesananLain->id}")
            ->assertForbidden();

        $this->actingAs($pemasokLogin)
            ->post("/pemasok/pesanan/{$pesananLain->id}/konfirmasi")
            ->assertForbidden();
    }

    public function test_pemasok_dapat_mengonfirmasi_pengiriman_pesanan(): void
    {
        $pemasokLogin = Pengguna::where('peran', 'pemasok')->firstOrFail();
        $pesanan = $this->buatPesanan($pemasokLogin->pemasok_id);
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();

        $this->actingAs($gudang)
            ->post("/pesanan/{$pesanan->id}/kirim")
            ->assertRedirect();

        $this->assertSame('dikirim', $pesanan->fresh()->status);

        $this->actingAs($pemasokLogin)
            ->post("/pemasok/pesanan/{$pesanan->id}/konfirmasi")
            ->assertRedirect();

        $pesanan->refresh();
        $this->assertSame('dikonfirmasi', $pesanan->status);
        $this->assertNotNull($pesanan->dikonfirmasi_pada);
    }

    public function test_portal_pemasok_menampilkan_dashboard_dan_status_pembayaran(): void
    {
        $pemasokLogin = Pengguna::where('peran', 'pemasok')->firstOrFail();

        $this->actingAs($pemasokLogin)->get('/pemasok')->assertOk()->assertSee('Portal Pemasok');
        $this->actingAs($pemasokLogin)->get('/pemasok/pembayaran')->assertOk()->assertSee('Status Pembayaran');
        $this->actingAs($pemasokLogin)->get('/pemasok/penerimaan')->assertOk();
    }
}
