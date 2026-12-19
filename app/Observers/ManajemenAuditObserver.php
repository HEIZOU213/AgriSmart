<?php

namespace App\Observers;

use App\Models\BiayaOperasional;
use App\Models\HasilPanen;
use App\Models\InformasiCuaca;
use App\Models\JadwalKebun;
use App\Models\Lahan;
use App\Models\StokBarang;
use App\Services\MnjAuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Mencatat setiap mutasi INSERT/UPDATE/DELETE pada modul Manajemen Kebun (MNJ)
 * ke tabel terpisah `audit_logs` dengan Hash Chain SHA-256 tanpa mengganggu `audit_trail`.
 */
class ManajemenAuditObserver
{
    public function created(Model $model): void
    {
        [$modul, $label] = $this->resolveContext($model);
        $newData = MnjAuditLogService::extractModelAttributes($model);

        MnjAuditLogService::log(
            modul: $modul,
            aktivitas: 'INSERT',
            userId: Auth::id() ?? ($model->user_id ?? null),
            idRecord: $model->getKey(),
            dataLama: null,
            dataBaru: $newData,
            keterangan: "Menambahkan {$label}"
        );
    }

    public function updated(Model $model): void
    {
        [$modul, $label] = $this->resolveContext($model);

        $original = $model->getOriginal();
        unset($original['id'], $original['user_id'], $original['created_at'], $original['updated_at']);
        $newData = MnjAuditLogService::extractModelAttributes($model);

        MnjAuditLogService::log(
            modul: $modul,
            aktivitas: 'UPDATE',
            userId: Auth::id() ?? ($model->user_id ?? null),
            idRecord: $model->getKey(),
            dataLama: $original,
            dataBaru: $newData,
            keterangan: "Memperbarui {$label}"
        );
    }

    public function deleted(Model $model): void
    {
        [$modul, $label] = $this->resolveContext($model);
        $oldData = MnjAuditLogService::extractModelAttributes($model);

        MnjAuditLogService::log(
            modul: $modul,
            aktivitas: 'DELETE',
            userId: Auth::id() ?? ($model->user_id ?? null),
            idRecord: $model->getKey(),
            dataLama: $oldData,
            dataBaru: null,
            keterangan: "Menghapus {$label}"
        );
    }

    private function resolveContext(Model $model): array
    {
        return match (true) {
            $model instanceof Lahan => ['data_lahan', 'data lahan ' . ($model->nama_lahan ?? '#' . $model->getKey())],
            $model instanceof StokBarang => ['persediaan_kebun', 'persediaan kebun ' . ($model->nama_barang ?? '#' . $model->getKey())],
            $model instanceof HasilPanen => ['hasil_panen', 'data hasil panen ' . ($model->varietas ?? '#' . $model->getKey())],
            $model instanceof JadwalKebun => ['jadwal_tanam_panen', 'jadwal tanam & panen ' . ($model->varietas_durian ?: ($model->jenis_aktivitas ?? '#' . $model->getKey()))],
            $model instanceof BiayaOperasional => ['biaya_operasional', 'biaya operasional ' . ($model->kategori_biaya ?: ($model->jenis_biaya ?? '#' . $model->getKey()))],
            $model instanceof InformasiCuaca => ['informasi_cuaca', 'informasi cuaca tanggal ' . optional($model->tanggal)->format('Y-m-d')],
            default => ['manajemen_kebun', 'data manajemen #' . $model->getKey()],
        };
    }
}
