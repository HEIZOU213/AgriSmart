<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    /** Penanda hanya diisi trigger DB/AuditTrailService (forceFill), bukan input pengguna. */
    protected $guarded = ['is_data_uji'];

    protected $casts = [
        'is_data_uji' => 'boolean',
        'waktu_aktivitas' => 'datetime',
        'data_lama' => 'array',
        'data_baru' => 'array',
    ];

    /**
     * Query operasional standar (daftar, statistik, pencarian, ekspor,
     * dashboard, deteksi mencurigakan) tidak memuat aktivitas data
     * contoh akun uji. Baris contoh tetap tersimpan dan tertelusur
     * terpisah lewat scopeHanyaDataUji()/scopeTermasukDataUji().
     * Aktivitas autentikasi/keamanan tidak pernah ditandai data uji,
     * sehingga tetap terlihat di operasional.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('operasional', function (Builder $query) {
            $query->where($query->getModel()->getTable().'.is_data_uji', false);
        });
    }

    /** Operasional standar (eksplisit; sama dengan perilaku bawaan). */
    public function scopeOperasional(Builder $query): Builder
    {
        return $query;
    }

    /** Buka penyaringan: ikut membaca aktivitas data contoh. Audit terpisah saja. */
    public function scopeTermasukDataUji(Builder $query): Builder
    {
        return $query->withoutGlobalScope('operasional');
    }

    /** Hanya aktivitas data contoh akun uji (penelusuran pengujian terpisah). */
    public function scopeHanyaDataUji(Builder $query): Builder
    {
        return $query->withoutGlobalScope('operasional')
            ->where($this->getTable().'.is_data_uji', true);
    }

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
            'manajemen_pengguna' => 'Manajemen Pengguna',
            'audit_trail' => 'Audit Trail',
            'dashboard_pembibitan' => 'Dashboard Pembibitan',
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
