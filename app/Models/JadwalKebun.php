<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalKebun extends Model
{
    protected $table = 'jadwal_kebun';

    protected $fillable = [
        'user_id',
        'lahan_id',
        'varietas_durian',
        'tanggal_tanam',
        'tanggal_panen',
        'jenis_aktivitas',
        'tanggal',
        'status',
        'catatan',
    ];

    protected $casts = [
        'tanggal'       => 'date',
        'tanggal_tanam' => 'date',
        'tanggal_panen' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lahan()
    {
        return $this->belongsTo(Lahan::class);
    }
}
