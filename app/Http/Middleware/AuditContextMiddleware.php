<?php

namespace App\Http\Middleware;

use App\Services\AuditTrailService;
use App\Services\MnjAuditLogService;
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

        $mnjModul = $this->mapMnjRouteToModul($routeName);
        if ($mnjModul) {
            $cacheKey = 'mnj_audit_access_' . Auth::id() . '_' . $routeName;
            if (session()->has($cacheKey) && now()->timestamp - (int) session($cacheKey) < 45) {
                return;
            }
            session([$cacheKey => now()->timestamp]);

            MnjAuditLogService::log(
                modul: $mnjModul,
                aktivitas: 'AKSES',
                userId: Auth::id(),
                keterangan: 'Mengakses halaman ' . str_replace('_', ' ', $mnjModul) . ' (' . $request->path() . ')',
                ipAddress: $request->ip()
            );
            return;
        }

        $modul = $this->mapRouteToModul($routeName);
        if (!$modul) {
            return;
        }

        // Hindari spam log jika pengguna me-refresh halaman yang sama dalam 45 detik (sertakan target bibit/record)
        $targetParam = $request->input('bibit_id') ?? implode('_', array_map(
            fn ($p) => $p instanceof \Illuminate\Database\Eloquent\Model ? (string) $p->getKey() : (string) $p,
            $request->route()?->parameters() ?? []
        ));
        $cacheKey = 'audit_access_' . Auth::id() . '_' . $routeName . '_' . $targetParam;
        if (session()->has($cacheKey) && now()->timestamp - (int) session($cacheKey) < 45) {
            return;
        }
        session([$cacheKey => now()->timestamp]);

        $bibitId = null;
        $kodeBibit = null;
        if ($request->filled('bibit_id')) {
            $bibitId = (int) $request->input('bibit_id');
            $kodeBibit = \App\Models\Bibit::where('id', $bibitId)->value('kode_bibit');
        } else {
            $routeBibit = $request->route('bibit');
            if ($routeBibit instanceof \App\Models\Bibit) {
                $bibitId = $routeBibit->id;
                $kodeBibit = $routeBibit->kode_bibit;
            }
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

    private function mapMnjRouteToModul(string $routeName): ?string
    {
        return match (true) {
            $routeName === 'portal.manajemen.dashboard' => 'dashboard_manajemen',
            str_starts_with($routeName, 'portal.manajemen.lahan.') => 'data_lahan',
            str_starts_with($routeName, 'portal.manajemen.stok.') => 'persediaan_kebun',
            str_starts_with($routeName, 'portal.manajemen.panen.') => 'hasil_panen',
            str_starts_with($routeName, 'portal.manajemen.jadwal.') => 'jadwal_tanam_panen',
            str_starts_with($routeName, 'portal.manajemen.biaya.') => 'biaya_operasional',
            str_starts_with($routeName, 'portal.manajemen.cuaca.') => 'informasi_cuaca',
            in_array($routeName, ['admin.laporan-mnj', 'admin.laporan-mnj.export', 'admin-mnj.laporan', 'admin-mnj.laporan.export'], true) => 'laporan_manajemen',
            default => null,
        };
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
            $routeName === 'admin.audit-trail.export' => 'audit_trail',
            str_starts_with($routeName, 'admin.users.') => 'manajemen_pengguna',
            default => null,
        };
    }
}
