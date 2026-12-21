<?php

namespace App\Models;

use App\Services\MnjAuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id',
        'modul',
        'aktivitas',
        'id_record',
        'data_lama',
        'data_baru',
        'keterangan',
        'ip_address',
        'waktu',
        'previous_hash',
        'current_hash',
    ];

    protected $casts = [
        'waktu'     => 'datetime',
        'data_lama' => 'array',
        'data_baru' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (AuditLog $model) {
            if (empty($model->waktu)) {
                $model->waktu = now()->startOfSecond();
            }

            if (empty($model->previous_hash)) {
                $model->previous_hash = MnjAuditLogService::resolveLatestHash();
            }
        });

        static::created(function (AuditLog $model) {
            if (empty($model->current_hash) && Schema::hasTable('audit_logs')) {
                $prevHash = $model->previous_hash ?: MnjAuditLogService::GENESIS_HASH;
                $currHash = MnjAuditLogService::computeHashForModel($model, $prevHash);

                DB::table('audit_logs')
                    ->where('id', $model->id)
                    ->update([
                        'previous_hash' => $prevHash,
                        'current_hash'  => $currHash,
                    ]);

                $model->previous_hash = $prevHash;
                $model->current_hash = $currHash;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getModulLabelAttribute(): string
    {
        return match ($this->modul) {
            'dashboard_manajemen' => 'Dashboard Manajemen Kebun',
            'data_lahan'          => 'Data Lahan',
            'persediaan_kebun'    => 'Persediaan Kebun',
            'hasil_panen'         => 'Hasil Panen',
            'jadwal_tanam_panen'  => 'Jadwal Tanam & Panen',
            'biaya_operasional'   => 'Biaya Operasional',
            'informasi_cuaca'     => 'Informasi Cuaca',
            'laporan_manajemen'   => 'Laporan Manajemen Kebun',
            'data_pengguna'       => 'Data Pengguna',
            default               => ucwords(str_replace('_', ' ', (string) $this->modul)),
        };
    }

    public function getShortPreviousHashAttribute(): string
    {
        if (empty($this->previous_hash)) {
            return '-';
        }
        return substr($this->previous_hash, 0, 8) . '...' . substr($this->previous_hash, -6);
    }

    public function getShortCurrentHashAttribute(): string
    {
        if (empty($this->current_hash)) {
            return '-';
        }
        return substr($this->current_hash, 0, 8) . '...' . substr($this->current_hash, -6);
    }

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
