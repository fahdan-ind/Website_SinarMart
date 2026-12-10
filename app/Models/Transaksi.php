<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'waktu' => 'datetime',
        'subtotal' => 'decimal:2',
        'diskon' => 'decimal:2',
        'diskon_manual' => 'decimal:2',
        'total' => 'decimal:2',
        'nominal_bayar' => 'decimal:2',
        'kembalian' => 'decimal:2',
    ];

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    public function retur()
    {
        return $this->hasMany(Retur::class, 'transaksi_id');
    }

    public function diskonOleh()
    {
        return $this->belongsTo(Pengguna::class, 'diskon_oleh');
    }

    public function labelMetode(): string
    {
        return match ($this->metode) {
            'tunai' => 'Tunai',
            'qris' => 'QRIS',
            'transfer' => 'Transfer',
            default => ucfirst($this->metode),
        };
    }

    public function isLunas(): bool
    {
        return $this->status === 'lunas';
    }

    public function isDidugaDuplikat(): bool
    {
        return $this->status === 'diduga_duplikat';
    }
}
