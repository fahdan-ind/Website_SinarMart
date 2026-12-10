<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JejakPerubahan extends Model
{
    protected $table = 'jejak_perubahan';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
