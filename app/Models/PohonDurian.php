<?php
namespace App\Models;

use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;

class PohonDurian extends Model
{
    use SembunyikanDataUji;

    protected $table = 'pohon_durian';
    protected $guarded = ['is_data_uji']; // penanda hanya seeder akun uji (forceFill)
    protected $casts = ['is_data_uji' => 'boolean', 'tanggal_tanam' => 'date'];

    public function user() { return $this->belongsTo(User::class); }
    public function monitoring() { return $this->hasMany(MonitoringPertumbuhan::class, 'pohon_id'); }
    public function jadwal() { return $this->hasMany(JadwalPerawatanPohon::class, 'pohon_id'); }
    
    // Relasi baru
    public function lahan() { return $this->belongsTo(Lahan::class, 'lahan_id'); }
    public function bibit() { return $this->belongsTo(Bibit::class, 'bibit_id'); }
    public function hasilPanen() { return $this->hasMany(HasilPanen::class, 'pohon_id'); }
}
