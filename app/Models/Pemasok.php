<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pemasok extends Model
{
    protected $table = 'pemasok';

    public $timestamps = false;

    protected $guarded = [];

    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'pemasok_id');
    }

    public function penerimaan()
    {
        return $this->hasMany(Penerimaan::class, 'pemasok_id');
    }

    public function pengguna()
    {
        return $this->hasMany(Pengguna::class, 'pemasok_id');
    }
}
