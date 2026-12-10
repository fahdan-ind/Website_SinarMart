<?php

namespace Database\Seeders;

use App\Models\Pemasok;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SinarMartSeeder extends Seeder
{
    /**
     * Menyiapkan akun demo dengan password ter-hash (bcrypt).
     * Data transaksi, barang, dan riwayat tidak diubah.
     */
    public function run(): void
    {
        $pemasok = Pemasok::firstOrCreate(
            ['nama' => 'CV Tirta Makmur'],
            ['kontak' => '0812-0000-0001']
        );

        $akun = [
            ['username' => 'pemilik', 'nama' => 'Pemilik', 'peran' => 'pemilik', 'password' => 'pemilik123', 'pemasok_id' => null],
            ['username' => 'rina', 'nama' => 'Rina', 'peran' => 'kasir', 'password' => 'kasir123', 'pemasok_id' => null],
            ['username' => 'gudang', 'nama' => 'Admin Gudang', 'peran' => 'admin_gudang', 'password' => 'gudang123', 'pemasok_id' => null],
            ['username' => 'pemasok', 'nama' => 'CV Tirta Makmur', 'peran' => 'pemasok', 'password' => 'pemasok123', 'pemasok_id' => $pemasok->id],
        ];

        foreach ($akun as $item) {
            Pengguna::updateOrCreate(
                ['username' => $item['username']],
                [
                    'nama' => $item['nama'],
                    'password_hash' => Hash::make($item['password']),
                    'peran' => $item['peran'],
                    'aktif' => 1,
                    'pemasok_id' => $item['pemasok_id'],
                ]
            );
        }
    }
}
