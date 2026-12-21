<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotDataset extends Model
{
    public const SUMBER_MODUL = ['pembibitan', 'pertumbuhan', 'manajemen_kebun', 'marketplace', 'hama_penyakit', 'umum', 'luar_domain'];
    public const STATUS = ['belum', 'tervalidasi'];

    protected $table = 'chatbot_dataset_pertanyaan';
    protected $primaryKey = 'id_dataset';
    protected $fillable = ['id_intent', 'teks_pertanyaan', 'teks_hash', 'sumber_modul', 'status_validasi', 'kelompok'];

    public function intent() { return $this->belongsTo(ChatbotIntent::class, 'id_intent', 'id_intent'); }

    /** Hash teks ternormalisasi (huruf kecil, hanya a-z0-9 dan spasi): sama dengan pemeriksaan duplikat di train.py. */
    public static function hashTeks(string $teks): string
    {
        $n = trim(preg_replace('/[^a-z0-9 ]/', '', mb_strtolower($teks)));

        return hash('sha256', $n);
    }
}
