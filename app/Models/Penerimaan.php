<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penerimaan extends Model
{
    protected $table = 'penerimaan';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'tanggal' => 'date',
        'jatuh_tempo' => 'date',
    ];

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailPenerimaan::class, 'penerimaan_id');
    }

    public function dibuatOleh()
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function diverifikasiOleh()
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh');
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(PembayaranPemasok::class, 'penerimaan_id');
    }

    public function totalFaktur(): float
    {
        return (float) $this->detail->sum(fn ($d) => $d->jumlah_faktur * $d->harga_beli);
    }

    public function totalDibayar(): float
    {
        return (float) $this->pembayaran->sum('jumlah');
    }

    public function sisaUtang(): float
    {
        return max($this->totalFaktur() - $this->totalDibayar(), 0);
    }

    public function statusPembayaran(): string
    {
        if ($this->status_bayar === 'tunai') {
            return 'Lunas';
        }

        if ($this->totalDibayar() <= 0) {
            return 'Belum Dibayar';
        }

        return $this->sisaUtang() <= 0.009 ? 'Lunas' : 'Dibayar Sebagian';
    }

    public function labelVerifikasi(): string
    {
        return match ($this->status_verifikasi) {
            'menunggu' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst($this->status_verifikasi),
        };
    }
}
