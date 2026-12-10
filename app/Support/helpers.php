<?php

use Carbon\Carbon;
use Carbon\CarbonInterface;

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi rupiah tanpa desimal.
     */
    function rupiah(float|int|string|null $angka, int $desimal = 0): string
    {
        return 'Rp '.number_format((float) $angka, $desimal, ',', '.');
    }
}

if (! function_exists('angka')) {
    /**
     * Format angka dengan pemisah ribuan Indonesia.
     */
    function angka(float|int|string|null $angka, int $desimal = 0): string
    {
        return number_format((float) $angka, $desimal, ',', '.');
    }
}

if (! function_exists('tanggal_id')) {
    /**
     * Format tanggal dalam bahasa Indonesia.
     */
    function tanggal_id(CarbonInterface|string|null $tanggal, bool $denganJam = false): string
    {
        if (empty($tanggal)) {
            return '-';
        }

        $waktu = $tanggal instanceof CarbonInterface ? $tanggal->copy() : Carbon::parse($tanggal);
        $waktu->locale('id');

        return $denganJam
            ? $waktu->translatedFormat('d M Y, H:i')
            : $waktu->translatedFormat('d M Y');
    }
}

if (! function_exists('inisial')) {
    /**
     * Ambil inisial nama untuk avatar.
     */
    function inisial(?string $nama): string
    {
        $nama = trim((string) $nama);

        if ($nama === '') {
            return 'SM';
        }

        $kata = preg_split('/\s+/', $nama) ?: [];
        $ambil = array_slice($kata, 0, 2);

        return strtoupper(implode('', array_map(fn ($k) => mb_substr($k, 0, 1), $ambil)));
    }
}

if (! function_exists('badge_status_transaksi')) {
    /**
     * Kelas badge untuk status transaksi.
     */
    function badge_status_transaksi(string $status): string
    {
        return match ($status) {
            'lunas' => 'badge-hijau',
            'diduga_duplikat' => 'badge-amber',
            'dibatalkan' => 'badge-merah',
            default => 'badge-abu',
        };
    }
}
