<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AdmController extends Controller
{
    // Ini fungsi yang dicari route Anda tadi
    public function cekNotifikasi()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Notifikasi Admin'
        ]);
    }

    // Jika ada fungsi index dashboard, tambahkan juga
    public function index()
    {
        return view('adm.adm_dashboard'); // Sesuaikan dengan nama view Anda
    }
}

