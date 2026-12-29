<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotPelatihan extends Model
{
    protected $table = 'chatbot_pelatihan';

    protected $guarded = [];

    protected $casts = ['aktif' => 'boolean', 'mulai_at' => 'datetime', 'selesai_at' => 'datetime',
        'diaktifkan_at' => 'datetime', 'metrik_json' => 'array', 'kelas_json' => 'array'];

    public const STATUS_AKTIF = ['antre', 'berjalan'];

    public function sedangBerjalan(): bool
    {
        return in_array($this->status, self::STATUS_AKTIF, true);
    }

    public static function berjalan(): ?self
    {
        return static::whereIn('status', self::STATUS_AKTIF)->latest('id')->first();
    }

    /**
     * Run yang statusnya masih harus dipolling halaman: pelatihan
     * antre/berjalan, ATAU pelatihan sudah berhasil tetapi aktivasi
     * menunggu-verifikasi/proses-aktivasi (rekonsiliasi belum pasti).
     */
    public static function perluPolling(): ?self
    {
        return static::where(function ($q) {
            $q->whereIn('status', self::STATUS_AKTIF)
                ->orWhereIn('aktivasi_status',
                    ['menunggu-verifikasi', 'proses-aktivasi']);
        })->latest('id')->first();
    }

    /**
     * Himpunan kelas kandidat (label intent + out_of_domain), terurut.
     * Sumber: kelas_json, lalu metrik layanan latih (kelas/distribusi),
     * terakhir label confusion matrix validasi (run lama). Null bila tidak
     * diketahui sama sekali — gerbang aktivasi menolak keadaan itu.
     *
     * @return string[]|null
     */
    public function kelasKandidat(): ?array
    {
        $kelas = $this->kelas_json;
        if (! is_array($kelas) || $kelas === []) {
            $m = is_array($this->metrik_json) ? $this->metrik_json : [];
            $kelas = $m['kelas'] ?? (isset($m['distribusi']) && is_array($m['distribusi'])
                ? array_keys($m['distribusi']) : null)
                ?? ($m['validasi_pengembangan']['confusion_matrix']['labels'] ?? null)
                ?? (isset($m['validasi_pengembangan']['per_kelas'])
                    ? array_keys($m['validasi_pengembangan']['per_kelas']) : null);
        }
        if (! is_array($kelas) || $kelas === []) {
            return null;
        }
        $kelas = array_values(array_unique(array_map('strval', $kelas)));
        sort($kelas);

        return $kelas;
    }
}
