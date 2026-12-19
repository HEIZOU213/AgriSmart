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
            $selectedBibit = Bibit::where('user_id', $userId)->find((int) $request->bibit_id);
        }

        $dariTanggal = $request->input('dari_tanggal');
        $sampaiTanggal = $request->input('sampai_tanggal');

        // Mode 1: Belum memilih bibit -> tampilkan daftar kartu ringkas per-bibit (rapi & tidak menumpuk panjang)
        if (!$selectedBibit) {
            $bibitQuery = Bibit::where('user_id', $userId)
                ->with('latestMonitoring')
                ->orderBy('kode_bibit');

            if ($request->filled('search')) {
                $s = $request->search;
                $bibitQuery->where(function ($q) use ($s) {
                    $q->where('kode_bibit', 'like', "%{$s}%")
                      ->orWhere('nama_varietas', 'like', "%{$s}%");
                });
            }

            $paginatedBibit = $bibitQuery->paginate(9)->withQueryString();
            $bibitSummaries = $paginatedBibit->getCollection()->map(function (Bibit $b) {
                $chart = AuditTrailService::buildGrowthChartFromAuditTrail($b->id);
                return [
                    'bibit'            => $b,
                    'latestMonitoring' => $b->latestMonitoring,
                    'summary'          => $chart['summary'] ?? [],
                ];
            });

            return view('pmb.pmb_riwayat.index', [
                'menuItems'      => $this->menuItems(),
                'bibitList'      => $bibitList,
                'selectedBibit'  => null,
                'paginatedBibit' => $paginatedBibit,
                'bibitSummaries' => $bibitSummaries,
                'dariTanggal'    => $dariTanggal,
                'sampaiTanggal'  => $sampaiTanggal,
                'search'         => $request->search,
            ]);
        }

        // Mode 2: 1 bibit terpilih -> tampilkan Detail + Grafik Garis + Timeline Perkembangan Bersih + Aktivitas
        $chartData = AuditTrailService::buildGrowthChartFromAuditTrail(
            $selectedBibit->id,
            $dariTanggal,
            $sampaiTanggal
        );

        // Timeline Perkembangan: HANYA milestone perkembangan fisik yang valid (dari poin grafik tervalidasi, urutan terbaru di atas)
        $timelinePerkembangan = collect(array_reverse($chartData['points'] ?? []));

        // Aktivitas yang Dilakukan: terpisah (Data Bibit, Hasil Okulasi, Jadwal Perawatan) tanpa log sinkronisasi otomatis kondisi
        $activityQuery = AuditTrail::with('user')
            ->where('bibit_id', $selectedBibit->id)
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
            ->get()
            ->reject(function (AuditTrail $act) {
                if ($act->modul === 'data_bibit' && $act->jenis_aktivitas === 'UPDATE') {
                    $changedKeys = array_keys($act->changed_fields);
                    return $changedKeys === ['kondisi'];
                }
                return false;
            })
            ->values();

        $latestMonitoring = MonitoringBibit::where('bibit_id', $selectedBibit->id)
            ->latest('tanggal')
            ->latest('id')
            ->first();

        $latestOkulasi = HasilOkulasi::where('bibit_id', $selectedBibit->id)
            ->latest('tanggal_okulasi')
            ->latest('id')
            ->first();

        return view('pmb.pmb_riwayat.index', [
            'menuItems'            => $this->menuItems(),
            'bibitList'            => $bibitList,
            'selectedBibit'        => $selectedBibit,
            'chartData'            => $chartData,
            'timelinePerkembangan' => $timelinePerkembangan,
            'aktivitasDilakukan'   => $aktivitasDilakukan,
            'latestMonitoring'     => $latestMonitoring,
            'latestOkulasi'        => $latestOkulasi,
            'dariTanggal'          => $dariTanggal,
            'sampaiTanggal'        => $sampaiTanggal,
            'search'               => $request->search,
        ]);
    }
}
