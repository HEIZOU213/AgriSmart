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
            'total'    => AuditTrail::count(),
            'hari_ini' => AuditTrail::whereDate('waktu_aktivitas', today())->count(),
            'mutasi'   => AuditTrail::whereIn('jenis_aktivitas', ['INSERT', 'UPDATE', 'DELETE'])->count(),
            'auth'     => AuditTrail::whereIn('jenis_aktivitas', ['LOGIN', 'LOGOUT', 'AKSES'])->count(),
        ];

        $users = User::orderBy('name')->get(['id', 'name', 'username', 'email', 'role']);

        $modulList = [
            'autentikasi'          => 'Autentikasi',
            'data_bibit'           => 'Data Bibit',
            'hasil_okulasi'        => 'Hasil Okulasi',
            'kondisi_pertumbuhan'  => 'Kondisi Pertumbuhan',
            'jadwal_perawatan'     => 'Jadwal Perawatan',
            'riwayat_perkembangan' => 'Riwayat Perkembangan',
            'katalog_daun'         => 'Katalog Daun',
            'manajemen_pengguna'   => 'Manajemen Pengguna',
            'audit_trail'          => 'Audit Trail',
        ];

        $jenisList = ['LOGIN', 'LOGOUT', 'AKSES', 'INSERT', 'UPDATE', 'DELETE'];

        return view('adm.adm_audit_trail.index', compact('logs', 'stats', 'users', 'modulList', 'jenisList'));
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
