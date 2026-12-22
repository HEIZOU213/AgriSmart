<?php

namespace App\Models;

use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;

class StokBarang extends Model
{
    use SembunyikanDataUji;
    protected $casts = ['is_data_uji' => 'boolean'];

    protected $table = 'stok_barang';

    protected $fillable = [
        'user_id',
        'lahan_id',
        'nama_barang',
        'kategori',
        'jumlah',
        'satuan',
        'harga_satuan',
        'catatan',
        'is_data_uji',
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
