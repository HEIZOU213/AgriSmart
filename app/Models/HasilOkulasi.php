<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HasilOkulasi extends Model
{
    protected $table = 'hasil_okulasi';

    protected $fillable = [
        'user_id',
        'bibit_id',
        'tanggal_okulasi',
        'batang_bawah',
        'batang_atas',
        'status_okulasi',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_okulasi' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bibit()
    {
        return $this->belongsTo(Bibit::class);
    }
}
