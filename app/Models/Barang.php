<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $table = 'barang';

    protected $primaryKey = 'kode';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'harga_beli' => 'decimal:2',
        'harga_jual' => 'decimal:2',
        'stok' => 'integer',
        'stok_minimum' => 'integer',
        'stok_rusak' => 'integer',
        'aktif' => 'boolean',
    ];

    public function detailTransaksi()
    {
        return $this->hasMany(DetailTransaksi::class, 'kode_barang', 'kode');
    }

    public function hargaKhusus()
    {
        return $this->hasMany(HargaKhusus::class, 'kode_barang', 'kode');
    }

    public function hargaKhususAktif()
    {
        return $this->hasOne(HargaKhusus::class, 'kode_barang', 'kode')
            ->where('aktif', 1)
            ->latest('waktu')
            ->latest('id');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', 1);
    }

    public function scopeStokMenipis($query)
    {
        return $query->where('aktif', 1)->whereColumn('stok', '<=', 'stok_minimum');
    }
}
