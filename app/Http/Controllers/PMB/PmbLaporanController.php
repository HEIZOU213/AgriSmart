<?php

namespace App\Http\Controllers\PMB;

use App\Models\Bibit;
use App\Models\PengadaanBibit;
use Illuminate\Support\Facades\Auth;

class PmbLaporanController extends PmbBaseController
{
    public function index()
    {
        $userId = Auth::id();
        $rekapStatus = Bibit::where('user_id', $userId)->selectRaw('status, SUM(jumlah) as total')->groupBy('status')->get();
        $rekapKondisi = Bibit::where('user_id', $userId)->selectRaw('kondisi, SUM(jumlah) as total')->groupBy('kondisi')->get();
        $pengadaanBulanIni = PengadaanBibit::where('user_id', $userId)->whereMonth('tanggal', now()->month)->sum('jumlah');

        return view('pmb.pmb_laporan', [
            'menuItems'         => $this->menuItems(),
            'rekapStatus'       => $rekapStatus,
            'rekapKondisi'      => $rekapKondisi,
            'pengadaanBulanIni' => $pengadaanBulanIni,
        ]);
    }
}
