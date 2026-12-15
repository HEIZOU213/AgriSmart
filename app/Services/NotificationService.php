<?php

namespace App\Services;

use App\Models\AuditTrail;
use App\Models\JadwalPerawatanBibit;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    /**
     * Kirim notifikasi ke satu pengguna tertentu.
     */
    public static function sendToUser(
        int $userId,
        string $judul,
        string $pesan,
        string $type = 'info',
        ?string $url = null
    ): ?Notifikasi {
        if (!Schema::hasTable('notifikasis')) {
            return null;
        }

        return Notifikasi::create([
            'user_id' => $userId,
            'judul'   => $judul,
            'pesan'   => $pesan,
            'type'    => $type,
            'url'     => $url,
            'is_read' => false,
        ]);
    }

    /**
     * Kirim notifikasi ke seluruh akun Admin (dengan opsi pencegahan duplikat dalam rentang menit).
     */
    public static function notifyAdmins(
        string $judul,
        string $pesan,
        string $type = 'warning',
        ?string $url = null,
        int $dedupeMinutes = 0
    ): void {
        if (!Schema::hasTable('notifikasis') || !Schema::hasTable('users')) {
            return;
        }

        $admins = User::where('role', 'admin')->pluck('id');
        foreach ($admins as $adminId) {
            if ($dedupeMinutes > 0) {
                $exists = Notifikasi::where('user_id', $adminId)
                    ->where('judul', $judul)
                    ->where('created_at', '>=', now()->subMinutes($dedupeMinutes))
                    ->exists();
                if ($exists) {
                    continue;
                }
            }

            Notifikasi::create([
                'user_id' => $adminId,
                'judul'   => $judul,
                'pesan'   => $pesan,
                'type'    => $type,
                'url'     => $url,
                'is_read' => false,
            ]);
        }
    }

    /**
     * Sinkronisasi notifikasi jadwal perawatan bibit yang jatuh tempo hari ini atau terlewat (maks 1x per hari per jadwal).
     */
    public static function syncFarmerScheduleReminders(int $userId): void
    {
        if (!Schema::hasTable('notifikasis') || !Schema::hasTable('jadwal_perawatan_bibit')) {
            return;
        }

        $dueSchedules = JadwalPerawatanBibit::with('bibit')
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->whereDate('tanggal_jadwal', '<=', today())
            ->orderBy('tanggal_jadwal')
            ->take(10)
            ->get();

        foreach ($dueSchedules as $jadwal) {
            $kode = $jadwal->bibit?->kode_bibit ?? ('Bibit #' . $jadwal->bibit_id);
            $isOverdue = $jadwal->tanggal_jadwal && $jadwal->tanggal_jadwal->isPast() && !$jadwal->tanggal_jadwal->isToday();
            $judul = $isOverdue
                ? "Jadwal Perawatan Terlambat ({$kode})"
                : "Jadwal Perawatan Hari Ini ({$kode})";

            $alreadySentToday = Notifikasi::where('user_id', $userId)
                ->where('judul', $judul)
                ->where('pesan', 'like', "%{$jadwal->jenis_perawatan}%")
                ->whereDate('created_at', today())
                ->exists();

            if ($alreadySentToday) {
                continue;
            }

            $tglLabel = $jadwal->tanggal_jadwal?->format('d M Y') ?? 'hari ini';
            $pesan = $isOverdue
                ? "Perawatan \"{$jadwal->jenis_perawatan}\" untuk bibit {$kode} dijadwalkan pada {$tglLabel} dan belum diselesaikan."
                : "Hari ini ({$tglLabel}) ada jadwal perawatan \"{$jadwal->jenis_perawatan}\" untuk bibit {$kode}.";

            self::sendToUser(
                userId: $userId,
                judul: $judul,
                pesan: $pesan,
                type: $isOverdue ? 'danger' : 'warning',
                url: route('portal.pembibitan.jadwal.index', [], false)
            );
        }
    }

    /**
     * Evaluasi apakah aktivitas audit terbaru perlu memicu notifikasi keamanan ke Admin.
     */
    public static function evaluateSecurityAlertsForAudit(AuditTrail $audit): void
    {
        if (!Schema::hasTable('notifikasis')) {
            return;
        }

        $auditUrl = '/admin/audit-trail';

        if ($audit->jenis_aktivitas === 'LOGIN_GAGAL') {
            if (str_contains((string) $audit->keterangan, 'Admin')) {
                self::notifyAdmins(
                    judul: 'Upaya Akses Admin Ditolak',
                    pesan: (string) $audit->keterangan,
                    type: 'danger',
                    url: $auditUrl . '?jenis_aktivitas=LOGIN_GAGAL',
                    dedupeMinutes: 10
                );
            }

            if ($audit->ip_address) {
                $recentFails = AuditTrail::where('jenis_aktivitas', 'LOGIN_GAGAL')
                    ->where('ip_address', $audit->ip_address)
                    ->where('waktu_aktivitas', '>=', now()->subDay())
                    ->count();

                if ($recentFails >= 3) {
                    self::notifyAdmins(
                        judul: 'Deteksi Login Gagal Berulang',
                        pesan: "IP {$audit->ip_address} tercatat {$recentFails}x gagal login dalam 24 jam terakhir.",
                        type: 'danger',
                        url: $auditUrl . '?jenis_aktivitas=LOGIN_GAGAL',
                        dedupeMinutes: 30
                    );
                }
            }
        }

        if ($audit->jenis_aktivitas === 'RESET_PASSWORD') {
            self::notifyAdmins(
                judul: 'Aktivitas Reset Password Pengguna',
                pesan: (string) $audit->keterangan,
                type: 'info',
                url: $auditUrl . '?jenis_aktivitas=RESET_PASSWORD'
            );
        }

        if ($audit->jenis_aktivitas === 'DELETE' && $audit->user_id) {
            $recentDeletes = AuditTrail::where('jenis_aktivitas', 'DELETE')
                ->where('user_id', $audit->user_id)
                ->where('waktu_aktivitas', '>=', now()->subDay())
                ->count();

            if ($recentDeletes >= 3) {
                $actorName = $audit->user?->name ?? 'Pengguna #' . $audit->user_id;
                self::notifyAdmins(
                    judul: 'Peringatan Penghapusan Data Tinggi',
                    pesan: "{$actorName} tercatat melakukan {$recentDeletes}x penghapusan data dalam 24 jam terakhir.",
                    type: 'warning',
                    url: $auditUrl . '?jenis_aktivitas=DELETE&user_id=' . $audit->user_id,
                    dedupeMinutes: 30
                );
            }
        }
    }

    /**
     * Sinkronisasi notifikasi keamanan admin dari log audit (termasuk trigger MySQL DELETE).
     */
    public static function syncAdminSecurityNotifications(): void
    {
        if (!Schema::hasTable('audit_trail') || !Schema::hasTable('notifikasis')) {
            return;
        }

        $since = now()->subDay();
        $auditUrl = '/admin/audit-trail';

        $bulkDeletes = AuditTrail::with('user')
            ->where('jenis_aktivitas', 'DELETE')
            ->where('waktu_aktivitas', '>=', $since)
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= 3')
            ->get();

        foreach ($bulkDeletes as $row) {
            $actorName = $row->user?->name ?? 'Pengguna #' . $row->user_id;
            self::notifyAdmins(
                judul: 'Peringatan Penghapusan Data Tinggi',
                pesan: "{$actorName} tercatat melakukan {$row->total}x penghapusan data dalam 24 jam terakhir.",
                type: 'warning',
                url: $auditUrl . '?jenis_aktivitas=DELETE&user_id=' . $row->user_id,
                dedupeMinutes: 60
            );
        }
    }
}
