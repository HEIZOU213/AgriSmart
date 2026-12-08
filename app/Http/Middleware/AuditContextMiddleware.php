<?php

namespace App\Http\Middleware;

use App\Services\AuditTrailService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditContextMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        AuditTrailService::setDatabaseActorContext(Auth::id(), $request->ip());

        $response = $next($request);

        $this->logModuleAccessIfApplicable($request);

        AuditTrailService::clearDatabaseActorContext();

        return $response;
    }

    private function logModuleAccessIfApplicable(Request $request): void
    {
        if (!Auth::check() || !$request->isMethod('GET') || $request->ajax() || $request->expectsJson()) {
            return;
        }

        $routeName = $request->route()?->getName();
        if (!$routeName) {
            return;
        }

        $modul = $this->mapRouteToModul($routeName);
        if (!$modul) {
            return;
        }

        // Hindari spam log jika pengguna me-refresh halaman yang sama dalam 45 detik
        $cacheKey = 'audit_access_' . Auth::id() . '_' . $routeName;
        if (session()->has($cacheKey) && now()->timestamp - (int) session($cacheKey) < 45) {
            return;
        }
        session([$cacheKey => now()->timestamp]);

        $bibitId = null;
        $kodeBibit = null;
        if ($routeName === 'portal.pembibitan.riwayat.index' && $request->filled('bibit_id')) {
            $bibitId = (int) $request->input('bibit_id');
        }

        AuditTrailService::log(
            modul: $modul,
            jenisAktivitas: 'AKSES',
            userId: Auth::id(),
            bibitId: $bibitId,
            kodeBibit: $kodeBibit,
            keterangan: 'Mengakses halaman ' . str_replace('_', ' ', $modul) . ' (' . $request->path() . ')',
            ipAddress: $request->ip()
        );
    }

    private function mapRouteToModul(string $routeName): ?string
    {
        return match (true) {
            $routeName === 'portal.pembibitan.dashboard' => 'dashboard_pembibitan',
            str_starts_with($routeName, 'portal.pembibitan.bibit.') => 'data_bibit',
            str_starts_with($routeName, 'portal.pembibitan.pengadaan.') => 'pengadaan_bibit',
            str_starts_with($routeName, 'portal.pembibitan.okulasi.') => 'hasil_okulasi',
            str_starts_with($routeName, 'portal.pembibitan.monitoring.') => 'kondisi_pertumbuhan',
            str_starts_with($routeName, 'portal.pembibitan.jadwal.') => 'jadwal_perawatan',
            str_starts_with($routeName, 'portal.pembibitan.riwayat.') => 'riwayat_perkembangan',
            str_starts_with($routeName, 'portal.pembibitan.katalog.') => 'katalog_daun',
            $routeName === 'portal.pembibitan.laporan' => 'laporan_pembibitan',
            str_starts_with($routeName, 'admin.audit-trail.') => 'audit_trail',
            str_starts_with($routeName, 'admin.users.') => 'manajemen_pengguna',
            default => null,
        };
    }
}
