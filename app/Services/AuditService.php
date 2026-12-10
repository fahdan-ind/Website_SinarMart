<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AuditService
{
    /**
     * Catat perubahan penting ke tabel jejak_perubahan.
     */
    public function catat(
        string $tabel,
        string $aksi,
        ?string $nilaiLama = null,
        ?string $nilaiBaru = null,
        ?string $alasan = null,
        ?int $penggunaId = null
    ): void {
        DB::table('jejak_perubahan')->insert([
            'waktu' => now(),
            'pengguna_id' => $penggunaId ?? auth()->id(),
            'tabel' => $tabel,
            'aksi' => $aksi,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alasan' => $alasan,
        ]);
    }
}
