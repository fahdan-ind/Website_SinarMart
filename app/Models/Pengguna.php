<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['password_hash'];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function shift()
    {
        return $this->hasMany(Shift::class, 'kasir_id');
    }

    public function isPemilik(): bool
    {
        return $this->peran === 'pemilik';
    }

    public function isAdminGudang(): bool
    {
        return $this->peran === 'admin_gudang';
    }

    public function isKasir(): bool
    {
        return $this->peran === 'kasir';
    }

    public function isPemasok(): bool
    {
        return $this->peran === 'pemasok';
    }

    public function labelPeran(): string
    {
        return match ($this->peran) {
            'pemilik' => 'Pemilik',
            'admin_gudang' => 'Admin Gudang',
            'kasir' => 'Kasir',
            'pemasok' => 'Pemasok',
            default => ucfirst($this->peran),
        };
    }
}
