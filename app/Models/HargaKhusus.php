<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HargaKhusus extends Model
{
    protected $table = 'harga_khusus';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'harga_jual' => 'decimal:2',
        'aktif' => 'boolean',
        'waktu' => 'datetime',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }

    public function disetujuiOleh()
    {
        return $this->belongsTo(Pengguna::class, 'disetujui_oleh');
    }
}
