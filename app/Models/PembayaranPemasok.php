<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranPemasok extends Model
{
    protected $table = 'pembayaran_pemasok';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
    ];

    public function penerimaan()
    {
        return $this->belongsTo(Penerimaan::class, 'penerimaan_id');
    }

    public function dibuatOleh()
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }
}
