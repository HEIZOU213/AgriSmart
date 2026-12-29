<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\MnjAuditLogService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmAuditLogHashController extends Controller
{
    private function viewContext(): array
    {
        $isAdminMnj = request()->routeIs('admin-mnj.*');

        return [
            'layoutComponent' => $isAdminMnj ? 'admin-mnj-layout' : 'admin-layout',
            'routePrefix'     => $isAdminMnj ? 'admin-mnj.audit-log' : 'admin.audit-log',
        ];
    }

    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);

        $logs = $query->orderByDesc('waktu')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $chainVerification = MnjAuditLogService::verifyHashChain();

        $stats = [
            'total'    => AuditLog::count(),
            'hari_ini' => AuditLog::whereDate('waktu', today())->count(),
            'mutasi'   => AuditLog::whereIn('aktivitas', ['INSERT', 'UPDATE', 'DELETE'])->count(),
            'akses'    => AuditLog::where('aktivitas', 'AKSES')->count(),
        ];

        $users = User::bukanAkunUjiChatbot()->whereIn('role', ['pekebun', 'admin_mnj'])
            ->orWhereIn('id', AuditLog::select('user_id')->whereNotNull('user_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email', 'role']);
        $modulList = MnjAuditLogService::MNJ_MODULS;
        $aktivitasList = ['INSERT', 'UPDATE', 'DELETE', 'AKSES'];
        ['layoutComponent' => $layoutComponent, 'routePrefix' => $routePrefix] = $this->viewContext();

        return view('adm.adm_audit_log.index', compact(
            'logs',
            'stats',
            'users',
            'modulList',
            'aktivitasList',
            'chainVerification',
            'layoutComponent',
            'routePrefix'
        ));
    }

    public function verify()
    {
        $result = MnjAuditLogService::verifyHashChain();
        ['routePrefix' => $routePrefix] = $this->viewContext();

        $message = $result['is_valid']
            ? "Verifikasi Hash Chain SHA-256 (audit_logs) selesai: Valid ({$result['valid_count']} dari {$result['total_checked']} catatan log utuh)."
            : "PERINGATAN: Hash Chain Broken terdeteksi! {$result['broken_count']} catatan log tidak valid (dimulai dari Log #{$result['first_broken_id']}).";

        return redirect()
            ->route($routePrefix . '.index')
            ->with('hash_chain_verified', $result)
            ->with($result['is_valid'] ? 'success' : 'error', $message);
    }

    public function show(AuditLog $auditLog)
    {
        $auditLog->load('user');
        $chainVerification = MnjAuditLogService::verifyHashChain();
        $entryStatus = $chainVerification['row_statuses'][$auditLog->id] ?? [
            'valid'           => false,
            'status'          => 'broken',
            'reason'          => 'Entri tidak ditemukan dalam rantai.',
            'recomputed_hash' => null,
        ];
        ['layoutComponent' => $layoutComponent, 'routePrefix' => $routePrefix] = $this->viewContext();

        return view('adm.adm_audit_log.show', compact(
            'auditLog',
            'entryStatus',
            'chainVerification',
            'layoutComponent',
            'routePrefix'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $logs = $this->filteredQuery($request)
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->get();

        $chainVerification = MnjAuditLogService::verifyHashChain();
        $rowStatuses = $chainVerification['row_statuses'] ?? [];

        $filename = 'audit-log-hash-chain-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($logs, $rowStatuses) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID Log',
                'Waktu',
                'Pengguna',
                'Role',
                'Modul',
                'Aktivitas',
                'ID Record',
                'Keterangan',
                'IP Address',
                'Previous Hash',
                'Current Hash',
                'Status Hash Chain',
            ]);

            foreach ($logs as $log) {
                $statusRow = $rowStatuses[$log->id] ?? null;
                $statusLabel = $statusRow
                    ? ($statusRow['status'] === 'valid' ? 'Valid' : 'Hash Chain Broken')
                    : '-';

                fputcsv($handle, [
                    $log->id,
                    $log->waktu?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    $log->user?->name ?? 'Sistem',
                    $log->user?->role ?? '-',
                    $log->modul_label,
                    $log->aktivitas,
                    $log->id_record ?? '-',
                    $log->keterangan ?? '-',
                    $log->ip_address ?? '-',
                    $log->previous_hash ?? '-',
                    $log->current_hash ?? '-',
                    $statusLabel,
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = AuditLog::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }
        if ($request->filled('modul')) {
            $query->where('modul', $request->input('modul'));
        }
        if ($request->filled('aktivitas')) {
            $query->where('aktivitas', $request->input('aktivitas'));
        }
        if ($request->filled('dari_tanggal')) {
            $query->whereDate('waktu', '>=', $request->input('dari_tanggal'));
        }
        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('waktu', '<=', $request->input('sampai_tanggal'));
        }
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('keterangan', 'like', "%{$s}%")
                  ->orWhere('current_hash', 'like', "%{$s}%")
                  ->orWhere('previous_hash', 'like', "%{$s}%");
            });
        }

        return $query;
    }
}
