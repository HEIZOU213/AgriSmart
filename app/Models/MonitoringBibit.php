<?php
namespace App\Models;
use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;
class MonitoringBibit extends Model {
    use SembunyikanDataUji;

    protected $table = 'monitoring_bibit';
    protected $fillable = ['user_id','bibit_id','tinggi_cm','jumlah_daun','kondisi','catatan',
        'is_data_uji','tanggal'];
    protected $casts = ['is_data_uji' => 'boolean', 'tanggal' => 'date'];
    public function user() { return $this->belongsTo(User::class); }
    public function bibit() { return $this->belongsTo(Bibit::class); }
}
