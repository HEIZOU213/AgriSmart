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

        $selectedBibit = null;
        if ($request->filled('bibit_id')) {
            $selectedBibit = Bibit::where('user_id', $userId)->find($request->bibit_id);
        }
        if (!$selectedBibit) {
            $selectedBibit = $bibitList->first();
        }

        $dariTanggal = $request->input('dari_tanggal');
        $sampaiTanggal = $request->input('sampai_tanggal');

        $timeline = collect();
        $chartData = [
            'labels' => [],
            'tinggi' => [],
            'daun' => [],
            'points' => [],
            'corrected_count' => 0,
            'anomalies' => [],
        ];
        $latestMonitoring = null;
        $latestOkulasi = null;

        if ($selectedBibit) {
            $timelineQuery = AuditTrail::with('user')
                ->where('bibit_id', $selectedBibit->id)
                ->whereIn('modul', ['data_bibit', 'hasil_okulasi', 'kondisi_pertumbuhan', 'jadwal_perawatan']);

            if ($dariTanggal) {
                $timelineQuery->whereDate('waktu_aktivitas', '>=', $dariTanggal);
            }
            if ($sampaiTanggal) {
                $timelineQuery->whereDate('waktu_aktivitas', '<=', $sampaiTanggal);
            }

            $timeline = $timelineQuery
                ->orderBy('waktu_aktivitas', 'desc')
                ->orderBy('id', 'desc')
                ->paginate(15)
                ->withQueryString();

            $chartData = AuditTrailService::buildGrowthChartFromAuditTrail(
                $selectedBibit->id,
                $dariTanggal,
                $sampaiTanggal
            );

            $latestMonitoring = MonitoringBibit::where('bibit_id', $selectedBibit->id)
                ->latest('tanggal')
                ->latest('id')
                ->first();

            $latestOkulasi = HasilOkulasi::where('bibit_id', $selectedBibit->id)
                ->latest('tanggal_okulasi')
                ->latest('id')
                ->first();
        }

        return view('pmb.pmb_riwayat.index', [
            'menuItems'        => $this->menuItems(),
            'bibitList'        => $bibitList,
            'selectedBibit'    => $selectedBibit,
            'timeline'         => $timeline,
            'chartData'        => $chartData,
            'latestMonitoring' => $latestMonitoring,
            'latestOkulasi'    => $latestOkulasi,
            'dariTanggal'      => $dariTanggal,
            'sampaiTanggal'    => $sampaiTanggal,
        ]);
    }
}
