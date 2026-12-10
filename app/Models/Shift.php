<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $table = 'shift';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'waktu_buka' => 'datetime',
        'waktu_tutup' => 'datetime',
        'modal_awal' => 'decimal:2',
        'uang_fisik' => 'decimal:2',
        'selisih' => 'decimal:2',
        'terkunci' => 'boolean',
    ];

    public function kasir()
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'shift_id');
    }

    public function transaksiLunas()
    {
        return $this->transaksi()->where('status', 'lunas');
    }

    public function totalPerMetode(string $metode): float
    {
        return (float) $this->transaksiLunas()->where('metode', $metode)->sum('total');
    }

    public function uangSeharusnya(): float
    {
        return (float) $this->modal_awal + $this->totalPerMetode('tunai');
    }

    public function isTerbuka(): bool
    {
        return $this->waktu_tutup === null && ! $this->terkunci;
    }
}
