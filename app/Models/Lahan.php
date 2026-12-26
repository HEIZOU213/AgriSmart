<?php

namespace App\Models;

use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;

class Lahan extends Model
{
    use SembunyikanDataUji;
    protected $casts = ['is_data_uji' => 'boolean'];

    protected $table = 'lahan';
    protected $guarded = ['is_data_uji']; // penanda hanya seeder akun uji (forceFill)

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pohon()
    {
        return $this->hasMany(PohonDurian::class, 'lahan_id');
    }

    public function panen()
    {
        return $this->hasMany(HasilPanen::class, 'lahan_id');
    }

    public function jadwal()
    {
        return $this->hasMany(JadwalKebun::class, 'lahan_id');
    }

    public function stokBarang()
    {
        return $this->hasMany(StokBarang::class, 'lahan_id');
    }

    public function biayaOperasional()
    {
        return $this->hasMany(BiayaOperasional::class, 'lahan_id');
    }

    public function informasiCuaca()
    {
        return $this->hasMany(InformasiCuaca::class, 'lahan_id');
    }
}
