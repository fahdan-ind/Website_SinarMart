<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'tanggal' => 'date',
        'dikonfirmasi_pada' => 'datetime',
    ];

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }

    public function dibuatOleh()
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function penerimaan()
    {
        return $this->hasMany(Penerimaan::class, 'pesanan_id');
    }

    public function totalNilai(): float
    {
        return (float) $this->detail->sum(fn ($d) => $d->jumlah * $d->harga_beli);
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'dikirim' => 'Dikirim',
            'dikonfirmasi' => 'Dikonfirmasi Pemasok',
            'diterima' => 'Diterima',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }
}
