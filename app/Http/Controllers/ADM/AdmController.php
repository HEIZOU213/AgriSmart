<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;

class AdmController extends Controller
{
    public function cekNotifikasi()
    {
        $userId = Auth::id();
        if ($userId) {
            NotificationService::syncAdminSecurityNotifications();
        }

        $unread = $userId
            ? Notifikasi::where('user_id', $userId)->where('is_read', false)->count()
            : 0;

        $latest = $userId
            ? Notifikasi::where('user_id', $userId)->latest('id')->take(5)->get(['id', 'judul', 'pesan', 'type', 'url', 'is_read', 'created_at'])
            : collect();

        return response()->json([
            'status'       => 'success',
            'message'      => 'Notifikasi Admin',
            'unread_count' => $unread,
            'data'         => $latest,
        ]);
    }

    public function index()
    {
        return view('adm.adm_dashboard');
    }
}
