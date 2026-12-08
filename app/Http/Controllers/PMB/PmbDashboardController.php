<?php

namespace App\Http\Controllers\PMB;

use App\Models\Bibit;
use App\Models\JadwalPerawatanBibit;
use App\Models\MonitoringBibit;
use App\Models\PengadaanBibit;
use Illuminate\Support\Facades\Auth;

class PmbDashboardController extends PmbBaseController
{
    public function index()
    {
        $userId = Auth::id();

        $stats = [
            'total_bibit'      => (int) Bibit::where('user_id', $userId)->whereNotIn('status', ['mati', 'ditanam'])->where('jumlah', '>', 0)->sum('jumlah'),
            'bibit_aktif'      => (int) Bibit::where('user_id', $userId)->where('status', 'aktif')->where('jumlah', '>', 0)->sum('jumlah'),
            'bibit_sehat'      => (int) Bibit::where('user_id', $userId)->whereNotIn('status', ['mati', 'ditanam'])->where('jumlah', '>', 0)->where('kondisi', 'sehat')->sum('jumlah'),
            'bibit_perawatan'  => (int) Bibit::where('user_id', $userId)->where('status', 'perawatan')->where('jumlah', '>', 0)->sum('jumlah'),
            'bibit_siap_tanam' => (int) Bibit::where('user_id', $userId)->where('status', 'siap_tanam')->where('jumlah', '>', 0)->sum('jumlah'),
        ];

        $jadwalHariIni = JadwalPerawatanBibit::where('user_id', $userId)
            ->where('status', 'pending')
            ->with('bibit')
            ->orderBy('tanggal_jadwal', 'asc')
            ->take(5)
            ->get();

        $bibitPerhatian = Bibit::where('user_id', $userId)
            ->whereNotIn('status', ['mati', 'ditanam'])
            ->where('jumlah', '>', 0)
            ->whereIn('kondisi', ['kritis', 'kurang_sehat'])
            ->orderByRaw("CASE WHEN kondisi = 'kritis' THEN 1 WHEN kondisi = 'kurang_sehat' THEN 2 ELSE 3 END")
            ->take(5)
            ->get();

        $aktivitasTerbaru = MonitoringBibit::where('user_id', $userId)
            ->with('bibit')
            ->latest()
            ->take(5)
            ->get();

        $pengadaanTerbaru = PengadaanBibit::where('user_id', $userId)
            ->latest()
            ->take(4)
            ->get();

        return view('pmb.pmb_dashboard', [
            'menuItems'        => $this->menuItems(),
            'stats'            => $stats,
            'jadwalHariIni'    => $jadwalHariIni,
            'bibitPerhatian'   => $bibitPerhatian,
            'aktivitasTerbaru' => $aktivitasTerbaru,
            'pengadaanTerbaru' => $pengadaanTerbaru,
        ]);
    }
}
