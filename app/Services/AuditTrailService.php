<?php

namespace App\Services;

use App\Models\AuditTrail;
use App\Models\Bibit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditTrailService
{
    /**
     * Catat aktivitas umum/aplikasi (LOGIN, LOGOUT, AKSES, manajemen pengguna, dll).
     */
    public static function log(
        string $modul,
        string $jenisAktivitas,
        ?int $userId = null,
        ?int $idRecord = null,
        ?int $bibitId = null,
        ?string $kodeBibit = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?string $keterangan = null,
        ?string $ipAddress = null,
        ?bool $isDataUji = null
    ): ?AuditTrail {
        if (!Schema::hasTable('audit_trail')) {
            return null;
        }

        $resolvedUserId = $userId ?? Auth::id();
        $resolvedIp = $ipAddress ?? (app()->runningInConsole() ? '127.0.0.1' : request()->ip());

        // Penanda data uji: hanya mutasi data contoh. Aktivitas
        // autentikasi/keamanan tidak pernah ditandai agar tetap
        // terlihat/tertinjau di Audit Trail operasional. Di MySQL
        // trigger BEFORE INSERT menegakkan aturan yang sama untuk
        // baris dari trigger audit; di sini untuk jalur aplikasi/SQLite.
        $jenis = strtoupper($jenisAktivitas);
        $tandaiUji = $isDataUji ?? false;
        if (! $tandaiUji && in_array($jenis, ['INSERT', 'UPDATE', 'DELETE'], true)) {
            if ($bibitId && Schema::hasColumn('bibit', 'is_data_uji')) {
                $tandaiUji = (bool) Bibit::termasukDataUji()->whereKey($bibitId)->value('is_data_uji');
            }
            if (! $tandaiUji && $resolvedUserId && Schema::hasColumn('users', 'is_akun_uji_chatbot')) {
                $tandaiUji = (bool) User::whereKey($resolvedUserId)->value('is_akun_uji_chatbot');
            }
        }
        if (! in_array($jenis, ['INSERT', 'UPDATE', 'DELETE'], true)) {
            $tandaiUji = false;
        }

        $entry = new AuditTrail();
        $entry->forceFill([
            'user_id'         => $resolvedUserId,
            'waktu_aktivitas' => now(),
            'modul'           => $modul,
            'jenis_aktivitas' => strtoupper($jenisAktivitas),
            'id_record'       => $idRecord,
            'bibit_id'        => $bibitId,
            'kode_bibit'      => $kodeBibit,
            'data_lama'       => $dataLama,
            'data_baru'       => $dataBaru,
            'keterangan'      => $keterangan,
            'ip_address'      => $resolvedIp,
            'is_data_uji'     => $tandaiUji,
        ])->save();

        if (in_array($entry->jenis_aktivitas, ['LOGIN_GAGAL', 'RESET_PASSWORD', 'DELETE'], true)) {
            NotificationService::evaluateSecurityAlertsForAudit($entry);
        }

        return $entry;
    }

    /**
     * Catat aktivitas login pengguna.
     */
    public static function logLogin(User $user, string $metode = 'web', ?Request $request = null): void
    {
        self::log(
            modul: 'autentikasi',
            jenisAktivitas: 'LOGIN',
            userId: $user->id,
            idRecord: $user->id,
            keterangan: "Pengguna {$user->name} ({$user->role}) berhasil login via {$metode}.",
            ipAddress: $request?->ip()
        );
    }

    /**
     * Catat aktivitas logout pengguna.
     */
    public static function logLogout(?User $user, ?Request $request = null): void
    {
        if (!$user) {
            return;
        }

        self::log(
            modul: 'autentikasi',
            jenisAktivitas: 'LOGOUT',
            userId: $user->id,
            idRecord: $user->id,
            keterangan: "Pengguna {$user->name} ({$user->role}) melakukan logout.",
            ipAddress: $request?->ip()
        );
    }

    /**
     * Catat percobaan login gagal atau ditolak untuk deteksi aktivitas mencurigakan.
     */
    public static function logFailedLogin(string $identifier, ?User $user = null, string $reason = 'Kredensial salah', ?Request $request = null): void
    {
        self::log(
            modul: 'autentikasi',
            jenisAktivitas: 'LOGIN_GAGAL',
            userId: $user?->id,
            idRecord: $user?->id,
            dataBaru: ['identifier' => mb_substr($identifier, 0, 120)],
            keterangan: "Percobaan login gagal untuk '{$identifier}': {$reason}.",
            ipAddress: $request?->ip()
        );
    }

    /**
     * Catat aktivitas reset password pengguna.
     */
    public static function logPasswordReset(User $user, ?Request $request = null): void
    {
        self::log(
            modul: 'autentikasi',
            jenisAktivitas: 'RESET_PASSWORD',
            userId: $user->id,
            idRecord: $user->id,
            keterangan: "Pengguna {$user->name} ({$user->role}) berhasil mereset kata sandi melalui OTP.",
            ipAddress: $request?->ip()
        );
    }

    /**
     * Set variabel sesi MySQL agar trigger database mengetahui aktor yang sedang aktif.
     */
    public static function setDatabaseActorContext(?int $userId, ?string $ipAddress): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        try {
            DB::statement('SET @audit_user_id = ?, @audit_ip = ?', [$userId, $ipAddress]);
        } catch (\Throwable $e) {
            // Jangan gagalkan request jika DB belum siap atau sedang migrasi awal
        }
    }

    public static function clearDatabaseActorContext(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        try {
            DB::statement('SET @audit_user_id = NULL, @audit_ip = NULL');
        } catch (\Throwable $e) {
            // Abaikan
        }
    }

    /**
     * Susun data grafik pertumbuhan per bibit dari catatan audit_trail (kondisi_pertumbuhan).
     * Setiap id_record kondisi_pertumbuhan diselesaikan ke kondisi mutakhirnya (jika di-UPDATE maka pakai
     * nilai terkoreksi, jika di-DELETE maka dikeluarkan dari grafik) agar grafik tidak jomplang akibat salah input.
     *
     * @return array{
     *   labels: array<int, string>,
     *   tinggi: array<int, float|null>,
     *   daun: array<int, int|null>,
     *   points: array<int, array<string, mixed>>,
     *   corrected_count: int,
     *   anomalies: array<int, array<string, mixed>>
     * }
     */
    public static function buildGrowthChartFromAuditTrail(
        int $bibitId,
        ?string $dariTanggal = null,
        ?string $sampaiTanggal = null
    ): array {
        $logs = AuditTrail::where('bibit_id', $bibitId)
            ->where('modul', 'kondisi_pertumbuhan')
            ->orderBy('waktu_aktivitas', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Resolusi titik grafik per (id_record + tanggal) dari log audit_trail:
        // - Edit pada tanggal baru = titik pertumbuhan baru tetap tercatat di grafik
        // - Edit pada tanggal sama = koreksi salah ketik menimpa nilai salah di tanggal tersebut
        // - Delete pada id_record = seluruh titik record tersebut dikeluarkan
        $records = [];
        foreach ($logs as $log) {
            $recId = $log->id_record;
            if (!$recId) {
                continue;
            }

            if ($log->jenis_aktivitas === 'DELETE') {
                foreach ($records as $k => $entry) {
                    if ($entry['id_record'] === $recId) {
                        $records[$k]['deleted'] = true;
                        $records[$k]['audit_count']++;
                    }
                }
                continue;
            }

            $payload = $log->data_baru;
            if (!is_array($payload)) {
                continue;
            }

            $rawTanggal = $payload['tanggal'] ?? $log->waktu_aktivitas->format('Y-m-d');
            $tanggal = substr((string) $rawTanggal, 0, 10);
            $pointKey = $recId . '_' . $tanggal;
            $newTinggi = isset($payload['tinggi_cm']) && $payload['tinggi_cm'] !== null ? (float) $payload['tinggi_cm'] : null;
            $newDaun = isset($payload['jumlah_daun']) && $payload['jumlah_daun'] !== null ? (int) $payload['jumlah_daun'] : null;

            $existing = $records[$pointKey] ?? null;
            $wasCorrected = $existing !== null
                && !$existing['deleted']
                && $log->jenis_aktivitas === 'UPDATE'
                && ($existing['tinggi_cm'] !== $newTinggi || $existing['jumlah_daun'] !== $newDaun);
            $auditCount = ($existing['audit_count'] ?? 0) + 1;

            $records[$pointKey] = [
                'id_record'   => $recId,
                'tanggal'     => $tanggal,
                'tinggi_cm'   => $newTinggi,
                'jumlah_daun' => $newDaun,
                'kondisi'     => $payload['kondisi'] ?? null,
                'catatan'     => $payload['catatan'] ?? null,
                'deleted'     => false,
                'corrected'   => ($existing['corrected'] ?? false) || $wasCorrected,
                'audit_count' => $auditCount,
                'waktu_log'   => $log->waktu_aktivitas,
            ];
        }

        // Filter hanya yang masih aktif (tidak di-delete) dan sesuai rentang tanggal
        $activePoints = collect($records)
            ->filter(fn (array $item) => !$item['deleted'])
            ->filter(function (array $item) use ($dariTanggal, $sampaiTanggal) {
                if ($dariTanggal && $item['tanggal'] < $dariTanggal) {
                    return false;
                }
                if ($sampaiTanggal && $item['tanggal'] > $sampaiTanggal) {
                    return false;
                }
                return true;
            })
            ->sortBy([
                ['tanggal', 'asc'],
                ['id_record', 'asc'],
            ])
            ->values();

        // Deteksi anomali/lonjakan ekstrem antar titik berurutan sebagai peringatan visual
        $anomalies = [];
        $prev = null;
        $pointsWithFlags = [];

        foreach ($activePoints as $idx => $point) {
            $isAnomaly = false;
            $anomalyReason = null;

            if ($prev !== null && $point['tinggi_cm'] !== null && $prev['tinggi_cm'] !== null && $prev['tinggi_cm'] > 0) {
                $ratio = $point['tinggi_cm'] / $prev['tinggi_cm'];
                if ($ratio >= 2.2 && ($point['tinggi_cm'] - $prev['tinggi_cm']) > 25) {
                    $isAnomaly = true;
                    $anomalyReason = "Lonjakan tinggi signifikan ({$prev['tinggi_cm']} cm → {$point['tinggi_cm']} cm)";
                } elseif ($point['tinggi_cm'] < ($prev['tinggi_cm'] * 0.65) && ($prev['tinggi_cm'] - $point['tinggi_cm']) > 5) {
                    $isAnomaly = true;
                    $anomalyReason = "Penurunan tinggi tidak wajar ({$prev['tinggi_cm']} cm → {$point['tinggi_cm']} cm)";
                }
            }

            if ($isAnomaly) {
                $anomalies[] = [
                    'id_record' => $point['id_record'],
                    'tanggal'   => $point['tanggal'],
                    'reason'    => $anomalyReason,
                ];
            }

            $point['is_anomaly'] = $isAnomaly;
            $point['anomaly_reason'] = $anomalyReason;
            $pointsWithFlags[] = $point;
            $prev = $point;
        }

        $labels = [];
        $tinggi = [];
        $daun = [];
        $prevT = null;
        $prevD = null;
        $enrichedPoints = [];

        foreach ($pointsWithFlags as $pt) {
            $pt['delta_tinggi'] = ($prevT !== null && $pt['tinggi_cm'] !== null) ? round($pt['tinggi_cm'] - $prevT, 2) : null;
            $pt['delta_daun'] = ($prevD !== null && $pt['jumlah_daun'] !== null) ? ($pt['jumlah_daun'] - $prevD) : null;
            if ($pt['tinggi_cm'] !== null) {
                $prevT = $pt['tinggi_cm'];
            }
            if ($pt['jumlah_daun'] !== null) {
                $prevD = $pt['jumlah_daun'];
            }

            $labels[] = \Carbon\Carbon::parse($pt['tanggal'])->translatedFormat('d M Y');
            $tinggi[] = $pt['tinggi_cm'];
            $daun[] = $pt['jumlah_daun'];
            $enrichedPoints[] = $pt;
        }

        // Hitung ringkasan laju pertumbuhan (Bab 2.2.6)
        $validTinggi = collect($enrichedPoints)->pluck('tinggi_cm')->filter(fn ($v) => $v !== null)->values();
        $validDaun = collect($enrichedPoints)->pluck('jumlah_daun')->filter(fn ($v) => $v !== null)->values();

        $tinggiAwal = $validTinggi->first();
        $tinggiAkhir = $validTinggi->last();
        $selisihTinggi = ($tinggiAwal !== null && $tinggiAkhir !== null) ? round($tinggiAkhir - $tinggiAwal, 2) : null;
        $persenTinggi = ($tinggiAwal !== null && $tinggiAwal > 0 && $selisihTinggi !== null)
            ? round(($selisihTinggi / $tinggiAwal) * 100, 1)
            : null;

        $daunAwal = $validDaun->first();
        $daunAkhir = $validDaun->last();
        $selisihDaun = ($daunAwal !== null && $daunAkhir !== null) ? ($daunAkhir - $daunAwal) : null;
        $persenDaun = ($daunAwal !== null && $daunAwal > 0 && $selisihDaun !== null)
            ? round(($selisihDaun / $daunAwal) * 100, 1)
            : null;

        return [
            'labels'          => $labels,
            'tinggi'          => $tinggi,
            'daun'            => $daun,
            'points'          => $enrichedPoints,
            'corrected_count' => collect($enrichedPoints)->where('corrected', true)->count(),
            'anomalies'       => $anomalies,
            'summary'         => [
                'tinggi_awal'    => $tinggiAwal,
                'tinggi_akhir'   => $tinggiAkhir,
                'selisih_tinggi' => $selisihTinggi,
                'persen_tinggi'  => $persenTinggi,
                'daun_awal'      => $daunAwal,
                'daun_akhir'     => $daunAkhir,
                'selisih_daun'   => $selisihDaun,
                'persen_daun'    => $persenDaun,
                'total_titik'    => count($enrichedPoints),
            ],
        ];
    }

    /**
     * Ekstrak atribut model untuk payload audit fallback (non-MySQL).
     */
    public static function extractModelAttributes(Model $model): array
    {
        $attrs = $model->getAttributes();
        unset($attrs['id'], $attrs['user_id'], $attrs['created_at'], $attrs['updated_at']);
        return $attrs;
    }
}
