<?php

namespace App\Http\Controllers\PMB;

use App\Models\AuditTrail;
use App\Models\Bibit;
use App\Models\HasilOkulasi;
use App\Models\MonitoringBibit;
use App\Services\AuditTrailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PmbRiwayatController extends PmbBaseController
{
    public function index(Request $request)
    {
        $userId = Auth::id();
        $bibitList = Bibit::where('user_id', $userId)->orderBy('kode_bibit')->get();

        $selectedBibitId = $request->filled('bibit_id') ? (int) $request->bibit_id : null;
        $dariTanggal = $request->input('dari_tanggal');
        $sampaiTanggal = $request->input('sampai_tanggal');

        $targetQuery = Bibit::where('user_id', $userId)->orderBy('kode_bibit');
        if ($selectedBibitId) {
            $targetQuery->where('id', $selectedBibitId);
        }

        $paginatedBibit = $targetQuery->paginate(5)->withQueryString();

        $bibitItems = $paginatedBibit->getCollection()->map(function (Bibit $bibit) use ($dariTanggal, $sampaiTanggal) {
            // 1. Timeline Perkembangan: HANYA dari modul kondisi_pertumbuhan
            $growthLogs = AuditTrail::with('user')
                ->where('bibit_id', $bibit->id)
                ->where('modul', 'kondisi_pertumbuhan')
                ->orderBy('waktu_aktivitas', 'desc')
                ->orderBy('id', 'desc')
                ->get()
                ->filter(function (AuditTrail $log) use ($dariTanggal, $sampaiTanggal) {
                    $payload = is_array($log->data_baru) ? $log->data_baru : (is_array($log->data_lama) ? $log->data_lama : []);
                    $tgl = isset($payload['tanggal'])
                        ? substr((string) $payload['tanggal'], 0, 10)
                        : $log->waktu_aktivitas?->timezone('Asia/Jakarta')->format('Y-m-d');

                    if ($dariTanggal && $tgl < $dariTanggal) {
                        return false;
                    }
                    if ($sampaiTanggal && $tgl > $sampaiTanggal) {
                        return false;
                    }
                    return true;
                })
                ->values();

            // 2. Aktivitas yang Dilakukan: terpisah (data_bibit, hasil_okulasi, jadwal_perawatan)
            $activityQuery = AuditTrail::with('user')
                ->where('bibit_id', $bibit->id)
                ->whereIn('modul', ['data_bibit', 'hasil_okulasi', 'jadwal_perawatan']);

            if ($dariTanggal) {
                $activityQuery->whereDate('waktu_aktivitas', '>=', $dariTanggal);
            }
            if ($sampaiTanggal) {
                $activityQuery->whereDate('waktu_aktivitas', '<=', $sampaiTanggal);
            }

            $aktivitasDilakukan = $activityQuery
                ->orderBy('waktu_aktivitas', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            // 3. Grafik Pertumbuhan & Laju Pertumbuhan dari Audit Trail
            $chartData = AuditTrailService::buildGrowthChartFromAuditTrail(
                $bibit->id,
                $dariTanggal,
                $sampaiTanggal
            );

            $latestMonitoring = MonitoringBibit::where('bibit_id', $bibit->id)
                ->latest('tanggal')
                ->latest('id')
                ->first();

            $latestOkulasi = HasilOkulasi::where('bibit_id', $bibit->id)
                ->latest('tanggal_okulasi')
                ->latest('id')
                ->first();

            return [
                'bibit'                => $bibit,
                'timelinePerkembangan' => $growthLogs,
                'aktivitasDilakukan'   => $aktivitasDilakukan,
                'chartData'            => $chartData,
                'latestMonitoring'     => $latestMonitoring,
                'latestOkulasi'        => $latestOkulasi,
            ];
        });

        return view('pmb.pmb_riwayat.index', [
            'menuItems'       => $this->menuItems(),
            'bibitList'       => $bibitList,
            'selectedBibitId' => $selectedBibitId,
            'paginatedBibit'  => $paginatedBibit,
            'bibitItems'      => $bibitItems,
            'dariTanggal'     => $dariTanggal,
            'sampaiTanggal'   => $sampaiTanggal,
        ]);
    }
}
