<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InformasiCuaca extends Model
{
    protected $table = 'informasi_cuaca';

    protected $fillable = [
        'user_id',
        'lahan_id',
        'tanggal',
        'suhu',
        'kondisi_cuaca',
        'kelembaban',
        'kecepatan_angin',
        'sumber',
        'catatan',
    ];

    protected $casts = [
        'tanggal'         => 'date',
        'suhu'            => 'float',
        'kecepatan_angin' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lahan()
    {
        return $this->belongsTo(Lahan::class, 'lahan_id');
    }
}
