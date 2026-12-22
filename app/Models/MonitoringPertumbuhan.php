<?php
namespace App\Models;
use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;
class MonitoringPertumbuhan extends Model {
    use SembunyikanDataUji;

    protected $table = 'monitoring_pertumbuhan';
    protected $fillable = ['user_id','pohon_id','tinggi_cm','diameter_batang','jumlah_cabang','kondisi','catatan',
        'is_data_uji','tanggal'];
    protected $casts = ['is_data_uji' => 'boolean', 'tanggal' => 'date'];
    public function user() { return $this->belongsTo(User::class); }
    public function pohon() { return $this->belongsTo(PohonDurian::class, 'pohon_id'); }
}
