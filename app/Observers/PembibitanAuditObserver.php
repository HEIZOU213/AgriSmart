<?php

namespace App\Observers;

use App\Models\Bibit;
use App\Models\HasilOkulasi;
use App\Models\JadwalPerawatanBibit;
use App\Models\MonitoringBibit;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Fallback observer untuk driver non-MySQL (seperti SQLite pada pengujian otomatis).
 * Pada MySQL, pencatatan INSERT/UPDATE/DELETE dilakukan otomatis oleh Database Trigger.
 */
class PembibitanAuditObserver
{
    public function created(Model $model): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            return;
        }

        [$modul, $bibitId, $kodeBibit] = $this->resolveContext($model);
        $newData = AuditTrailService::extractModelAttributes($model);

        AuditTrailService::log(
            modul: $modul,
            jenisAktivitas: 'INSERT',
            userId: Auth::id() ?? ($model->user_id ?? null),
            idRecord: $model->getKey(),
            bibitId: $bibitId,
            kodeBibit: $kodeBibit,
            dataLama: null,
            dataBaru: $newData,
            keterangan: "Menambahkan data {$modul} ({$kodeBibit})",
            isDataUji: (bool) ($model->is_data_uji ?? false)
        );
    }

    public function updated(Model $model): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            return;
        }

        [$modul, $bibitId, $kodeBibit] = $this->resolveContext($model);

        $original = $model->getOriginal();
        unset($original['id'], $original['user_id'], $original['created_at'], $original['updated_at']);
        $newData = AuditTrailService::extractModelAttributes($model);

        AuditTrailService::log(
            modul: $modul,
            jenisAktivitas: 'UPDATE',
            userId: Auth::id() ?? ($model->user_id ?? null),
            idRecord: $model->getKey(),
            bibitId: $bibitId,
            kodeBibit: $kodeBibit,
            dataLama: $original,
            dataBaru: $newData,
            keterangan: "Memperbarui data {$modul} ({$kodeBibit})",
            isDataUji: (bool) ($model->is_data_uji ?? false)
        );
    }

    public function deleted(Model $model): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            return;
        }

        [$modul, $bibitId, $kodeBibit] = $this->resolveContext($model);
        $oldData = AuditTrailService::extractModelAttributes($model);

        AuditTrailService::log(
            modul: $modul,
            jenisAktivitas: 'DELETE',
            userId: Auth::id() ?? ($model->user_id ?? null),
            idRecord: $model->getKey(),
            bibitId: $bibitId,
            kodeBibit: $kodeBibit,
            dataLama: $oldData,
            dataBaru: null,
            keterangan: "Menghapus data {$modul} ({$kodeBibit})",
            isDataUji: (bool) ($model->is_data_uji ?? false)
        );
    }

    private function resolveContext(Model $model): array
    {
        if ($model instanceof Bibit) {
            return ['data_bibit', $model->id, $model->kode_bibit];
        }

        $bibitId = $model->bibit_id ?? null;
        $kodeBibit = $bibitId ? Bibit::termasukDataUji()->where('id', $bibitId)->value('kode_bibit') : null;

        $modul = match (true) {
            $model instanceof HasilOkulasi => 'hasil_okulasi',
            $model instanceof MonitoringBibit => 'kondisi_pertumbuhan',
            $model instanceof JadwalPerawatanBibit => 'jadwal_perawatan',
            default => 'pembibitan',
        };

        return [$modul, $bibitId, $kodeBibit];
    }
}
