<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPenerimaan extends Model
{
    protected $table = 'detail_penerimaan';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'jumlah_faktur' => 'integer',
        'jumlah_baik' => 'integer',
        'jumlah_rusak' => 'integer',
        'harga_beli' => 'decimal:2',
    ];

    public function penerimaan()
    {
        return $this->belongsTo(Penerimaan::class, 'penerimaan_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }
}
