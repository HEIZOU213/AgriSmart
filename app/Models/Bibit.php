<?php
namespace App\Models;

use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;

class Bibit extends Model
{
    use SembunyikanDataUji;

    protected $table = 'bibit';
    protected $guarded = ['is_data_uji']; // penanda hanya seeder akun uji (forceFill)
    protected $casts = ['is_data_uji' => 'boolean', 'tanggal_semai' => 'date'];

    public function user() { return $this->belongsTo(User::class); }
    public function okulasi() { return $this->hasMany(HasilOkulasi::class); }
    public function jadwal() { return $this->hasMany(JadwalPerawatanBibit::class); }
    public function monitoring() { return $this->hasMany(MonitoringBibit::class); }
    public function latestMonitoring() { return $this->hasOne(MonitoringBibit::class)->latestOfMany('tanggal'); }
    public function auditTrails() { return $this->hasMany(AuditTrail::class, 'bibit_id'); }
    
    // Relasi ke pohon (setelah ditanam)
    public function pohon() { return $this->hasMany(PohonDurian::class, 'bibit_id'); }
}
