<?php
namespace App\Models;
use App\Models\Concerns\SembunyikanDataUji;
use Illuminate\Database\Eloquent\Model;
class JadwalPerawatanPohon extends Model {
    use SembunyikanDataUji;

    protected $table = 'jadwal_perawatan_pohon';
    protected $fillable = ['user_id','pohon_id','jenis_perawatan','tanggal_jadwal','status','catatan','is_data_uji'];
    protected $casts = ['is_data_uji' => 'boolean', 'tanggal_jadwal' => 'date'];
    public function user() { return $this->belongsTo(User::class); }
    public function pohon() { return $this->belongsTo(PohonDurian::class, 'pohon_id'); }
}
