<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use App\Models\AuditTrail;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmAuditTrailController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);

        $logs = $query->orderBy('waktu_aktivitas', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total'       => AuditTrail::count(),
            'hari_ini'    => AuditTrail::whereDate('waktu_aktivitas', today())->count(),
            'mutasi'      => AuditTrail::whereIn('jenis_aktivitas', ['INSERT', 'UPDATE', 'DELETE'])->count(),
            'auth'        => AuditTrail::whereIn('jenis_aktivitas', ['LOGIN', 'LOGOUT', 'AKSES', 'LOGIN_GAGAL', 'RESET_PASSWORD'])->count(),
            'mencurigakan'=> AuditTrail::where('jenis_aktivitas', 'LOGIN_GAGAL')->where('waktu_aktivitas', '>=', now()->subDay())->count(),
        ];

        $suspiciousAlerts = $this->detectSuspiciousActivities();

        $users = User::orderBy('name')->get(['id', 'name', 'username', 'email', 'role']);

        $modulList = [
            'autentikasi'          => 'Autentikasi',
            'dashboard_pembibitan' => 'Dashboard Pembibitan',
            'data_bibit'           => 'Data Bibit',
            'pengadaan_bibit'      => 'Pengadaan Bibit',
            'hasil_okulasi'        => 'Hasil Okulasi',
            'kondisi_pertumbuhan'  => 'Kondisi Pertumbuhan',
            'jadwal_perawatan'     => 'Jadwal Perawatan',
            'riwayat_perkembangan' => 'Riwayat Perkembangan',
            'katalog_daun'         => 'Katalog Daun',
            'laporan_pembibitan'   => 'Laporan Pembibitan',
            'manajemen_pengguna'   => 'Manajemen Pengguna',
            'audit_trail'          => 'Audit Trail',
        ];

        $jenisList = ['LOGIN', 'LOGIN_GAGAL', 'LOGOUT', 'RESET_PASSWORD', 'AKSES', 'INSERT', 'UPDATE', 'DELETE'];

        return view('adm.adm_audit_trail.index', compact('logs', 'stats', 'suspiciousAlerts', 'users', 'modulList', 'jenisList'));
    }

    /**
     * Segmentasi & deteksi aktivitas yang berpotensi mencurigakan (24 jam terakhir).
     *
     * @return array<int, array{level: string, title: string, detail: string, filter: array<string, mixed>}>
     */
    private function detectSuspiciousActivities(): array
    {
        $alerts = [];
        $since = now()->subDay();

        // 1. Deteksi percobaan login gagal berulang (>= 3 kali dalam 24 jam)
        $failedByIp = AuditTrail::where('jenis_aktivitas', 'LOGIN_GAGAL')
            ->where('waktu_aktivitas', '>=', $since)
            ->selectRaw('ip_address, COUNT(*) as total')
            ->groupBy('ip_address')
            ->havingRaw('COUNT(*) >= 3')
            ->get();

        foreach ($failedByIp as $row) {
            $alerts[] = [
                'level'  => 'high',
                'title'  => 'Percobaan Login Gagal Berulang',
                'detail' => "IP {$row->ip_address} tercatat {$row->total}x gagal login dalam 24 jam terakhir.",
                'filter' => ['jenis_aktivitas' => 'LOGIN_GAGAL'],
            ];
        }

        // 2. Deteksi percobaan login admin lewat jalur umum / ditolak
        $adminRejects = AuditTrail::where('jenis_aktivitas', 'LOGIN_GAGAL')
            ->where('waktu_aktivitas', '>=', $since)
            ->where('keterangan', 'like', '%Admin%')
            ->count();

        if ($adminRejects > 0) {
            $alerts[] = [
                'level'  => 'medium',
                'title'  => 'Upaya Akses Admin Tidak Sah / Ditolak',
                'detail' => "Tercatat {$adminRejects}x upaya login akun Admin di luar jalur resmi dalam 24 jam terakhir.",
                'filter' => ['jenis_aktivitas' => 'LOGIN_GAGAL'],
            ];
        }

        // 3. Deteksi penghapusan data massal (>= 3 operasi DELETE oleh 1 pengguna dalam 24 jam)
        $bulkDeletes = AuditTrail::with('user')
            ->where('jenis_aktivitas', 'DELETE')
            ->where('waktu_aktivitas', '>=', $since)
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= 3')
            ->get();

        foreach ($bulkDeletes as $row) {
            $userName = $row->user?->name ?? 'Pengguna #' . $row->user_id;
            $alerts[] = [
                'level'  => 'medium',
                'title'  => 'Aktivitas Penghapusan Data Tinggi',
                'detail' => "{$userName} melakukan {$row->total}x penghapusan data dalam 24 jam terakhir.",
                'filter' => ['jenis_aktivitas' => 'DELETE', 'user_id' => $row->user_id],
            ];
        }

        return $alerts;
    }

    public function show(AuditTrail $auditTrail)
    {
        $auditTrail->load(['user', 'bibit']);
        return view('adm.adm_audit_trail.show', compact('auditTrail'));
    }

    public function export(Request $request): StreamedResponse
    {
        $logs = $this->filteredQuery($request)
            ->orderBy('waktu_aktivitas', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $filename = 'audit-trail-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'ID Log',
                'Waktu Aktivitas',
                'Pengguna',
                'Role',
                'Modul',
                'Jenis Aktivitas',
                'ID Record',
                'Kode Bibit',
                'Data Lama (Before)',
                'Data Baru (After)',
                'Keterangan',
                'IP Address',
            ]);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->id,
                    $log->waktu_aktivitas?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    $log->user?->name ?? 'Sistem / Guest',
                    $log->user?->role ?? '-',
                    $log->modul_label,
                    $log->jenis_aktivitas,
                    $log->id_record ?? '-',
                    $log->kode_bibit ?? '-',
                    $log->data_lama ? json_encode($log->data_lama, JSON_UNESCAPED_UNICODE) : '-',
                    $log->data_baru ? json_encode($log->data_baru, JSON_UNESCAPED_UNICODE) : '-',
                    $log->keterangan ?? '-',
                    $log->ip_address ?? '-',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = AuditTrail::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('modul')) {
            $query->where('modul', $request->modul);
        }
        if ($request->filled('jenis_aktivitas')) {
            $query->where('jenis_aktivitas', $request->jenis_aktivitas);
        }
        if ($request->filled('dari_tanggal')) {
            $query->whereDate('waktu_aktivitas', '>=', $request->dari_tanggal);
        }
        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('waktu_aktivitas', '<=', $request->sampai_tanggal);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('kode_bibit', 'like', "%{$s}%")
                  ->orWhere('keterangan', 'like', "%{$s}%")
                  ->orWhere('id_record', 'like', "%{$s}%")
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%"));
            });
        }

        return $query;
    }
}
