<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthDanHakAksesTest extends TestCase
{
    use DatabaseTransactions;

    private function pengguna(string $peran, array $tambahan = []): Pengguna
    {
        return Pengguna::create(array_merge([
            'nama' => 'Uji '.ucfirst($peran),
            'username' => 'uji_'.uniqid(),
            'password_hash' => Hash::make('rahasia123'),
            'peran' => $peran,
            'aktif' => 1,
        ], $tambahan));
    }

    public function test_pengguna_dapat_login_dengan_kredensial_benar(): void
    {
        $this->post('/login', [
            'username' => 'pemilik',
            'password' => 'pemilik123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertSame('pemilik', auth()->user()->peran);
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $this->post('/login', [
            'username' => 'pemilik',
            'password' => 'password-salah',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $user = $this->pengguna('kasir');
        $user->update(['aktif' => 0]);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/barang')->assertRedirect('/login');
    }

    public function test_kasir_tidak_boleh_mengakses_master_barang(): void
    {
        $kasir = $this->pengguna('kasir');

        $this->actingAs($kasir)->get('/barang')->assertForbidden();
        $this->actingAs($kasir)->get('/stok')->assertForbidden();
    }

    public function test_admin_gudang_tidak_boleh_memverifikasi_penerimaan(): void
    {
        $gudang = $this->pengguna('admin_gudang');

        $this->actingAs($gudang)
            ->post('/penerimaan/1/verifikasi', ['keputusan' => 'setuju'])
            ->assertForbidden();
    }

    public function test_pemasok_dialihkan_ke_portal_pemasok(): void
    {
        $pemasok = Pengguna::where('peran', 'pemasok')->firstOrFail();

        $this->actingAs($pemasok)->get('/dashboard')->assertRedirect('/pemasok');
    }

    public function test_pemilik_dapat_membuka_laporan_dan_jejak_perubahan(): void
    {
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();

        $this->actingAs($pemilik)->get('/laporan')->assertOk();
        $this->actingAs($pemilik)->get('/jejak-perubahan')->assertOk();
    }
}
