<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditTrail extends Model
{
    protected $table = 'audit_trail';

    protected $fillable = [
        'user_id',
        'waktu_aktivitas',
        'modul',
        'jenis_aktivitas',
        'id_record',
        'bibit_id',
        'kode_bibit',
        'data_lama',
        'data_baru',
        'keterangan',
        'ip_address',
    ];

    protected $casts = [
        'waktu_aktivitas' => 'datetime',
        'data_lama' => 'array',
        'data_baru' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bibit()
    {
        return $this->belongsTo(Bibit::class);
    }

    /**
     * Label modul yang mudah dibaca oleh pengguna.
     */
    public function getModulLabelAttribute(): string
    {
        return match ($this->modul) {
            'autentikasi' => 'Autentikasi',
            'data_bibit' => 'Data Bibit',
            'hasil_okulasi' => 'Hasil Okulasi',
            'kondisi_pertumbuhan' => 'Kondisi Pertumbuhan',
            'jadwal_perawatan' => 'Jadwal Perawatan',
            'riwayat_perkembangan' => 'Riwayat Perkembangan',
            'katalog_daun' => 'Katalog Daun',
            'manajemen_pengguna' => 'Manajemen Pengguna',
            'audit_trail' => 'Audit Trail',
            'dashboard_pembibitan' => 'Dashboard Pembibitan',
            'pengadaan_bibit' => 'Pengadaan Bibit',
            'laporan_pembibitan' => 'Laporan Pembibitan',
            default => ucwords(str_replace('_', ' ', (string) $this->modul)),
        };
    }

    /**
     * Menghitung daftar perubahan field antara data_lama dan data_baru.
     */
    public function getChangedFieldsAttribute(): array
    {
        $old = is_array($this->data_lama) ? $this->data_lama : [];
        $new = is_array($this->data_baru) ? $this->data_baru : [];
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));

        $changes = [];
        foreach ($keys as $key) {
            $oldVal = $old[$key] ?? null;
            $newVal = $new[$key] ?? null;
            if ((string) $oldVal !== (string) $newVal) {
                $changes[$key] = [
                    'old' => $oldVal,
                    'new' => $newVal,
                ];
            }
        }

        return $changes;
    }
}
