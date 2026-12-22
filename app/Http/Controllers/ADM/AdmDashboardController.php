<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use App\Models\AuditTrail;
use App\Models\Bibit;
use App\Models\HasilOkulasi;
use App\Models\KontenEdukasi;
use App\Models\Notifikasi;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdmDashboardController extends Controller
{
    public function index()
    {
        // 1. Statistik Dasar (User & Konten)
        $totalUsers = User::bukanAkunUjiChatbot()->count();
        $totalPetani = User::bukanAkunUjiChatbot()->where('role', 'pekebun')->count();
        $totalKonsumen = User::bukanAkunUjiChatbot()->where('role', 'user')->count();
        $totalKonten = KontenEdukasi::count();

        // 2. Statistik Keuangan Marketplace
        
        // A. Hitung Keuntungan Admin (Total kolom admin_fee dari pesanan sukses)
        $keuntunganAdmin = Pesanan::whereIn('status', ['paid', 'shipping', 'done'])
                                  ->sum('admin_fee');

        // B. Total Volume Transaksi Marketplace (Gross Merchandise Value)
        $volumeTransaksi = Pesanan::whereIn('status', ['paid', 'shipping', 'done'])
                                  ->sum('total_harga');

        if (Auth::id()) {
            NotificationService::syncAdminSecurityNotifications();
        }

        // 3. Statistik Monitoring Audit Trail & Pembibitan (Skripsi)
        $auditStats = [
            'total_logs'       => Schema::hasTable('audit_trail') ? AuditTrail::count() : 0,
            'logs_hari_ini'    => Schema::hasTable('audit_trail') ? AuditTrail::whereDate('waktu_aktivitas', today())->count() : 0,
            'login_gagal_24j'  => Schema::hasTable('audit_trail') ? AuditTrail::where('jenis_aktivitas', 'LOGIN_GAGAL')->where('waktu_aktivitas', '>=', now()->subDay())->count() : 0,
            'total_bibit'      => Schema::hasTable('bibit') ? Bibit::count() : 0,
            'okulasi_berhasil' => Schema::hasTable('hasil_okulasi') ? HasilOkulasi::where('status_okulasi', 'berhasil')->count() : 0,
            'unread_notif'     => Schema::hasTable('notifikasis') ? Notifikasi::where('user_id', Auth::id())->where('is_read', false)->count() : 0,
        ];

        // Masukkan semua ke array $stats
        $stats = [
            'total_users' => $totalUsers,
            'total_petani' => $totalPetani,
            'total_konsumen' => $totalKonsumen,
            'total_konten_edukasi' => $totalKonten,
            
            // Data Keuangan
            'pendapatan_bersih' => $keuntunganAdmin,
            'volume_transaksi'  => $volumeTransaksi,
        ];

        return view('adm.adm_dashboard', compact('stats', 'auditStats'));
    }
}

