<?php

namespace App\Models;

use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;

class JadwalKebun extends Model
{
    use SembunyikanDataUji;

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
        'is_data_uji',
    ];

    protected $casts = ['is_data_uji' => 'boolean', 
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
