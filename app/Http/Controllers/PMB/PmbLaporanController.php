<?php

namespace App\Http\Controllers\PMB;

use App\Models\Bibit;
use App\Models\HasilOkulasi;
use Illuminate\Support\Facades\Auth;

class PmbLaporanController extends PmbBaseController
{
    public function index()
    {
        $userId = Auth::id();
        $rekapStatus = Bibit::where('user_id', $userId)->selectRaw('status, SUM(jumlah) as total')->groupBy('status')->get();
        $rekapKondisi = Bibit::where('user_id', $userId)->selectRaw('kondisi, SUM(jumlah) as total')->groupBy('kondisi')->get();
        $totalBibit = (int) Bibit::where('user_id', $userId)->sum('jumlah');
        $siapTanam = (int) Bibit::where('user_id', $userId)->where('status', 'siap_tanam')->sum('jumlah');
        $okulasiBerhasil = HasilOkulasi::where('user_id', $userId)->where('status_okulasi', 'berhasil')->count();

        return view('pmb.pmb_laporan', [
            'menuItems'       => $this->menuItems(),
            'rekapStatus'     => $rekapStatus,
            'rekapKondisi'    => $rekapKondisi,
            'totalBibit'      => $totalBibit,
            'siapTanam'       => $siapTanam,
            'okulasiBerhasil' => $okulasiBerhasil,
        ]);
    }
}
