<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda "data berubah, model belum dilatih ulang". Satu baris (id = 1).
 * Dinaikkan oleh ChatbotDataObserver setiap dataset/intent dibuat, diubah, atau dihapus.
 */
class ChatbotModelStatus extends Model
{
    protected $table = 'chatbot_model_status';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = ['dilatih_at' => 'datetime', 'perubahan_terakhir_at' => 'datetime',
        'kelas_aktif_json' => 'array', 'konfig_latih_hanya_valid' => 'boolean'];

    /** Konfigurasi latih efektif: override snapshot demo bila ada, else .env. */
    public function latihHanyaValid(): bool
    {
        return $this->konfig_latih_hanya_valid !== null
            ? (bool) $this->konfig_latih_hanya_valid
            : (bool) config('chatbot.latih_hanya_valid');
    }

    public function toleransiF1(): float
    {
        return $this->konfig_toleransi_f1 !== null
            ? (float) $this->konfig_toleransi_f1
            : (float) config('chatbot.latih_toleransi_f1', 0.02);
    }

    public static function ambil(): self
    {
        return static::firstOrCreate(['id' => 1], ['perubahan' => 0]);
    }

    public static function catatPerubahan(): void
    {
        try {
            static::ambil();
            DB::table('chatbot_model_status')->where('id', 1)
                ->update(['perubahan' => DB::raw('perubahan + 1'), 'perubahan_terakhir_at' => now()]);
        } catch (\Throwable $e) {
            report($e);   // pencatatan penanda tidak boleh menggagalkan penyimpanan data admin
        }
    }

    /** Jumlah perubahan yang belum dilatih; 0 bila tabel belum ada (sebelum migrasi). Dipakai sidebar di setiap halaman admin. */
    public static function jumlahBelumDilatih(): int
    {
        try {
            if (! Schema::hasTable('chatbot_model_status')) {
                return 0;
            }

            return (int) DB::table('chatbot_model_status')->where('id', 1)->value('perubahan');
        } catch (\Throwable) {
            return 0;
        }
    }
}
