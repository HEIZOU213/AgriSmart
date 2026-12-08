<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KatalogDaun extends Model
{
    protected $table = 'katalog_daun';

    protected $fillable = [
        'user_id',
        'nama_varietas',
        'kode_varietas',
        'bentuk_daun',
        'ujung_daun',
        'pangkal_daun',
        'tepi_daun',
        'warna_daun',
        'ukuran_daun',
        'ciri_khas',
        'gambar_daun',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
