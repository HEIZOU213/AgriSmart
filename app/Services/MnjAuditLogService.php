<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MnjAuditLogService
{
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    public const MNJ_MODULS = [
        'dashboard_manajemen' => 'Dashboard Manajemen Kebun',
        'data_lahan'          => 'Data Lahan',
        'persediaan_kebun'    => 'Persediaan Kebun',
        'hasil_panen'         => 'Hasil Panen',
        'jadwal_tanam_panen'  => 'Jadwal Tanam & Panen',
        'biaya_operasional'   => 'Biaya Operasional',
        'informasi_cuaca'     => 'Informasi Cuaca',
        'laporan_manajemen'   => 'Laporan Manajemen Kebun',
        'data_pengguna'       => 'Data Pengguna',
    ];

    /**
     * Hitung hash SHA-256 (64 karakter heksadesimal) untuk satu entri audit_logs.
     */
    public static function computeHash(
        int $id,
        ?int $userId,
        string $modul,
        string $aktivitas,
        string $waktu,
        ?string $keterangan,
        string $previousHash
    ): string {
        $payload = json_encode([
            'id'            => $id,
            'user_id'       => $userId,
            'modul'         => $modul,
            'aktivitas'     => strtoupper($aktivitas),
            'waktu'         => $waktu,
            'keterangan'    => $keterangan ?? '',
            'previous_hash' => $previousHash,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return hash('sha256', (string) $payload);
    }

    public static function computeHashForModel(AuditLog $entry, string $previousHash): string
    {
        $waktuStr = $entry->waktu instanceof \Carbon\CarbonInterface
            ? $entry->waktu->format('Y-m-d H:i:s')
            : substr((string) $entry->waktu, 0, 19);

        return self::computeHash(
            id: (int) $entry->id,
            userId: $entry->user_id !== null ? (int) $entry->user_id : null,
            modul: (string) $entry->modul,
            aktivitas: (string) $entry->aktivitas,
            waktu: $waktuStr,
            keterangan: $entry->keterangan !== null ? (string) $entry->keterangan : null,
            previousHash: $previousHash
        );
    }

    public static function resolveLatestHash(bool $lock = false): string
    {
        if (!Schema::hasTable('audit_logs')) {
            return self::GENESIS_HASH;
        }

        $query = AuditLog::whereNotNull('current_hash')->orderByDesc('id');
        if ($lock) {
            $query->lockForUpdate();
        }

        $latest = $query->value('current_hash');
        return !empty($latest) ? (string) $latest : self::GENESIS_HASH;
    }

    /**
     * Catat aktivitas modul MNJ ke tabel khusus audit_logs dengan rantai Hash Chain SHA-256.
     */
    public static function log(
        string $modul,
        string $aktivitas,
        ?int $userId = null,
        ?int $idRecord = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?string $keterangan = null,
        ?string $ipAddress = null
    ): ?AuditLog {
        if (!Schema::hasTable('audit_logs')) {
            return null;
        }

        $resolvedUserId = $userId ?? Auth::id();
        $resolvedIp = $ipAddress ?? (app()->runningInConsole() ? '127.0.0.1' : request()->ip());

        return DB::transaction(function () use (
            $modul,
            $aktivitas,
            $resolvedUserId,
            $idRecord,
            $dataLama,
            $dataBaru,
            $keterangan,
            $resolvedIp
        ) {
            $prevHash = self::resolveLatestHash(true);
            $waktu = now()->startOfSecond();

            $created = AuditLog::create([
                'user_id'       => $resolvedUserId,
                'modul'         => $modul,
                'aktivitas'     => strtoupper($aktivitas),
                'id_record'     => $idRecord,
                'data_lama'     => $dataLama,
                'data_baru'     => $dataBaru,
                'keterangan'    => $keterangan,
                'ip_address'    => $resolvedIp,
                'waktu'         => $waktu,
                'previous_hash' => $prevHash,
            ]);

            if (empty($created->current_hash)) {
                $currHash = self::computeHashForModel($created, $prevHash);
                DB::table('audit_logs')
                    ->where('id', $created->id)
                    ->update(['current_hash' => $currHash]);
                $created->current_hash = $currHash;
            }

            return $created;
        }, 5); // ulangi bila MySQL membatalkan transaksi karena deadlock antar pencatatan bersamaan
    }

    /**
     * Verifikasi keutuhan seluruh rantai Hash Chain (SHA-256) pada tabel audit_logs.
     */
    public static function verifyHashChain(?int $userIdFilter = null): array
    {
        if (!Schema::hasTable('audit_logs')) {
            return [
                'is_valid'        => true,
                'status'          => 'empty',
                'total_checked'   => 0,
                'valid_count'     => 0,
                'broken_count'    => 0,
                'first_broken_id' => null,
                'broken_entries'  => [],
                'row_statuses'    => [],
            ];
        }

        $rows = AuditLog::orderBy('id')->get();
        if ($rows->isEmpty()) {
            return [
                'is_valid'        => true,
                'status'          => 'empty',
                'total_checked'   => 0,
                'valid_count'     => 0,
                'broken_count'    => 0,
                'first_broken_id' => null,
                'broken_entries'  => [],
                'row_statuses'    => [],
            ];
        }

        $expectedPrevHash = self::GENESIS_HASH;
        $totalChecked = 0;
        $validCount = 0;
        $brokenCount = 0;
        $firstBrokenId = null;
        $brokenEntries = [];
        $rowStatuses = [];

        foreach ($rows as $row) {
            $totalChecked++;
            $actualPrev = (string) ($row->previous_hash ?? '');
            $actualCurr = (string) ($row->current_hash ?? '');
            $recomputed = self::computeHashForModel($row, $actualPrev !== '' ? $actualPrev : $expectedPrevHash);

            $reasons = [];
            if ($actualPrev === '' || $actualCurr === '') {
                $reasons[] = 'Nilai previous_hash atau current_hash kosong/hilang.';
            }
            if ($actualPrev !== '' && !hash_equals($expectedPrevHash, $actualPrev)) {
                $reasons[] = 'previous_hash tidak cocok dengan current_hash log sebelumnya (indikasi log dihapus, ditukar, atau rantai terputus).';
            }
            if ($actualCurr !== '' && !hash_equals($recomputed, $actualCurr)) {
                $reasons[] = 'Nilai SHA-256 tidak cocok dengan current_hash tersimpan (isi data log telah diubah).';
            }

            if (empty($reasons) && $firstBrokenId !== null) {
                $reasons[] = "Rantai Hash Chain telah terputus sejak Log #{$firstBrokenId}.";
            }

            $rowValid = empty($reasons);
            if ($rowValid) {
                $validCount++;
            } else {
                $brokenCount++;
                if ($firstBrokenId === null) {
                    $firstBrokenId = (int) $row->id;
                }
                $brokenEntries[] = [
                    'id'                     => (int) $row->id,
                    'user_id'                => $row->user_id,
                    'modul'                  => $row->modul,
                    'aktivitas'              => $row->aktivitas,
                    'waktu'                  => optional($row->waktu)->format('Y-m-d H:i:s'),
                    'reason'                 => implode(' ', $reasons),
                    'expected_previous_hash' => $expectedPrevHash,
                    'actual_previous_hash'   => $actualPrev,
                    'expected_current_hash'  => $recomputed,
                    'actual_current_hash'    => $actualCurr,
                ];
            }

            $rowStatuses[$row->id] = [
                'valid'           => $rowValid,
                'status'          => $rowValid ? 'valid' : 'broken',
                'reason'          => $rowValid ? null : implode(' ', $reasons),
                'recomputed_hash' => $recomputed,
            ];

            $expectedPrevHash = $actualCurr !== '' ? $actualCurr : $recomputed;
        }

        if ($userIdFilter !== null) {
            $userIds = $rows->where('user_id', $userIdFilter)->pluck('id')->all();
            $userChecked = count($userIds);
            $userValid = 0;
            $userBroken = 0;
            foreach ($userIds as $uid) {
                if (!empty($rowStatuses[$uid]['valid'])) {
                    $userValid++;
                } else {
                    $userBroken++;
                }
            }

            return [
                'is_valid'        => $brokenCount === 0,
                'status'          => $brokenCount === 0 ? 'valid' : 'broken',
                'total_checked'   => $totalChecked,
                'valid_count'     => $validCount,
                'broken_count'    => $brokenCount,
                'user_checked'    => $userChecked,
                'user_valid'      => $userValid,
                'user_broken'     => $userBroken,
                'first_broken_id' => $firstBrokenId,
                'broken_entries'  => $brokenEntries,
                'row_statuses'    => $rowStatuses,
            ];
        }

        return [
            'is_valid'        => $brokenCount === 0,
            'status'          => $brokenCount === 0 ? 'valid' : 'broken',
            'total_checked'   => $totalChecked,
            'valid_count'     => $validCount,
            'broken_count'    => $brokenCount,
            'first_broken_id' => $firstBrokenId,
            'broken_entries'  => $brokenEntries,
            'row_statuses'    => $rowStatuses,
        ];
    }

    public static function extractModelAttributes(Model $model): array
    {
        $attrs = $model->getAttributes();
        unset($attrs['id'], $attrs['user_id'], $attrs['created_at'], $attrs['updated_at']);
        return $attrs;
    }
}
