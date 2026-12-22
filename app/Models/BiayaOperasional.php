<?php

namespace App\Models;

use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;

class BiayaOperasional extends Model
{
    use SembunyikanDataUji;

    protected $table = 'biaya_operasional';

    protected $fillable = [
        'user_id',
        'lahan_id',
        'kategori_biaya',
        'jenis_biaya',
        'jumlah',
        'tanggal',
        'catatan',
        'is_data_uji',
    ];

    protected $casts = ['is_data_uji' => 'boolean', 
        'tanggal' => 'date',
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
