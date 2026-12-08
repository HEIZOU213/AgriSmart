<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

// --- Impor Tambahan untuk Socialite ---
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
// -------------------------------------

// --- Impor Controller (Terorganisir Berdasarkan Modul) ---
// AUTH
use App\Http\Controllers\AUTH\AuthCustomController as CustomAuthController;
use App\Http\Controllers\AUTH\AuthForgotPasswordController;
use App\Http\Controllers\AUTH\AuthOtpController;

// PUB
use App\Http\Controllers\PUB\PubAboutController as AboutController;
use App\Http\Controllers\PUB\PubEdukasiController as EdukasiController;
use App\Http\Controllers\PUB\PubHomepageController as HomepageController;
use App\Http\Controllers\PUB\PubKontakController as KontakController;
use App\Http\Controllers\PUB\PubPortalController as PortalController;

// MKP
use App\Http\Controllers\MKP\MkpCartController as CartController;
use App\Http\Controllers\MKP\MkpChatController as MarketChatController;
use App\Http\Controllers\MKP\MkpCheckoutController as CheckoutController;
use App\Http\Controllers\MKP\MkpMidtransController as PetaniMidtransController;
use App\Http\Controllers\MKP\MkpOrderChatController as ChatController;
use App\Http\Controllers\MKP\MkpPesananKonsumenController as KonsumenPesanan;
use App\Http\Controllers\MKP\MkpPesananPetaniController as PetaniPesananController;
use App\Http\Controllers\MKP\MkpPetaniDashboardController as PetaniDashboard;
use App\Http\Controllers\MKP\MkpPortalController as MarketplacePortalController;
use App\Http\Controllers\MKP\MkpProdukPetaniController as PetaniProduk;
use App\Http\Controllers\MKP\MkpProdukPublikController as ProdukController;
use App\Http\Controllers\MKP\MkpScanController as PetaniScanController;

// IOT
use App\Http\Controllers\IOT\IotController;

// --- [PERBAIKAN 1] IMPOR MIDDLEWARE ACTIVITY ---
use App\Http\Middleware\UserActivity;

// ADM
use App\Http\Controllers\ADM\AdmAuditTrailController as AdminAuditTrailController;
use App\Http\Controllers\ADM\AdmAuthController as AdminAuthController;
use App\Http\Controllers\ADM\AdmController as AdminController;
use App\Http\Controllers\ADM\AdmDashboardController as AdminDashboard;
use App\Http\Controllers\ADM\AdmEdukasiController as AdminKontenEdukasi;
use App\Http\Controllers\ADM\AdmUserController as AdminUserController;

// PMB (Pembibitan)
use App\Http\Controllers\PMB\PmbBibitController;
use App\Http\Controllers\PMB\PmbDashboardController;
use App\Http\Controllers\PMB\PmbJadwalController;
use App\Http\Controllers\PMB\PmbKatalogDaunController;
use App\Http\Controllers\PMB\PmbLaporanController;
use App\Http\Controllers\PMB\PmbMonitoringController;
use App\Http\Controllers\PMB\PmbOkulasiController;
use App\Http\Controllers\PMB\PmbPengadaanController;
use App\Http\Controllers\PMB\PmbRiwayatController;

// PTB & MNJ
use App\Http\Controllers\PTB\PtbPertumbuhanController as PertumbuhanController;
use App\Http\Controllers\MNJ\MnjManajemenController as ManajemenController;

/*
|--------------------------------------------------------------------------
| BAGIAN 1: RUTE PUBLIK & GUEST
|--------------------------------------------------------------------------
*/

// Halaman Publik (Bisa diakses siapa saja)
Route::get('/', [HomepageController::class, 'index'])->name('homepage');
Route::get('/tentang', [AboutController::class, 'index'])->name('tentang.index');
Route::get('/edukasi', [EdukasiController::class, 'index'])->name('edukasi.index');
Route::get('/edukasi/{slug}', [EdukasiController::class, 'show'])->name('edukasi.show');
Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');
Route::get('/produk/{id}', [ProdukController::class, 'show'])->whereNumber('id')->name('produk.show');

// --- LAYANAN SMART GARDEN IOT (FRONTEND BARU) ---
Route::get('/layanan/smart-garden', [IotController::class, 'serviceIndex'])->name('layanan.index');
Route::get('/layanan/smart-garden/{serial_number}', [IotController::class, 'serviceShow'])->name('layanan.show');

// Form Kontak
Route::get('/kontak', [KontakController::class, 'show'])->name('kontak.show');
Route::post('/kontak', [KontakController::class, 'store'])->name('kontak.store');

// --- AUTHENTICATION (GUEST ONLY) ---
Route::middleware('guest')->group(function () {
    
    // --- LOGIN OTP ROUTES (BARU) ---
    Route::get('/login-otp', [AuthOtpController::class, 'showLoginForm'])->name('login.otp');
    Route::post('/login-otp', [AuthOtpController::class, 'loginWithPassword'])->name('login.otp.step1')->middleware('throttle:auth');
    Route::get('/verify-otp', [AuthOtpController::class, 'showVerifyForm'])->name('otp.verify');
    Route::post('/verify-otp', [AuthOtpController::class, 'verifyOtp'])->name('otp.verify.submit')->middleware('throttle:auth');
    
    // [TAMBAHAN] Rute Kirim Ulang OTP via AJAX (POST)
    Route::post('/otp/resend', [AuthOtpController::class, 'resendOtp'])->name('otp.resend')->middleware('throttle:auth');
    // -------------------------------

    Route::get('/register', [CustomAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [CustomAuthController::class, 'processRegister'])->middleware('throttle:auth');

    Route::get('/login', [CustomAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomAuthController::class, 'processLogin'])->middleware('throttle:auth');

    // --- LUPA PASSWORD OTP ROUTES (BARU) ---
    Route::get('/forgot-password', [AuthForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [AuthForgotPasswordController::class, 'sendResetOtp'])->name('password.email')->middleware('throttle:auth');
    Route::get('/reset-password-verify', [AuthForgotPasswordController::class, 'showVerifyForm'])->name('password.verify');
    Route::post('/reset-password-verify', [AuthForgotPasswordController::class, 'verifyOtp'])->name('password.verify.submit')->middleware('throttle:auth');
    Route::get('/reset-password', [AuthForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthForgotPasswordController::class, 'resetPassword'])->name('password.reset.update');
    // ---------------------------------------

    // Socialite Google
    Route::get('/auth/google/redirect', function () {
        return Socialite::driver('google')->redirect();
    })->name('socialite.google.redirect');

    Route::get('/auth/callback', function () {
        try {
            $socialiteUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect('/login')->withErrors(['socialite' => 'Otentikasi Google gagal. Silakan coba lagi.']);
        }

        $email = $socialiteUser->getEmail();
        $googleId = $socialiteUser->getId();
        $provider = 'google';

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->provider = $provider;
            $user->provider_id = $googleId;
            $user->foto_profil = $socialiteUser->getAvatar();
            $user->save();
        } else {
            $user = User::create([
                'name' => $socialiteUser->getName() ?? explode('@', $email)[0],
                'email' => $email,
                'provider' => $provider,
                'provider_id' => $googleId,
                'foto_profil' => $socialiteUser->getAvatar(),
                'email_verified_at' => now(),
                'role' => 'user',
                'password' => null,
            ]);
        }

        Auth::login($user, true);
        \App\Services\AuditTrailService::logLogin($user, 'google_oauth', request());
        return redirect('/dashboard');
    })->name('socialite.google.callback');

    // Admin Login
    Route::get('/master-control/masuk', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/master-control/masuk', [AdminAuthController::class, 'login'])->name('admin.login.submit')->middleware('throttle:auth');
});

/*
|--------------------------------------------------------------------------
| BAGIAN 2: RUTE TERPROTEKSI (WAJIB LOGIN)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {

    // Logout
    Route::post('/logout', [CustomAuthController::class, 'logout'])->name('logout');

    // --- [BARU] LOGIKA REDIRECT LOGIN KHUSUS HALAMAN LAYANAN ---
    Route::get('/layanan-auth-redirect', function () {
        return redirect()->route('layanan.index');
    })->name('layanan.auth.check');
    // ------------------------------------------------------------

    // Keranjang & Checkout
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    // --- ROUTES CART (UPDATED) ---
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add/{id}', [CartController::class, 'store'])->name('cart.store');

    // [PENTING] Route Baru untuk AJAX Update Quantity
    Route::post('/cart/update-quantity/{id}', [CartController::class, 'updateQuantityAjax'])->name('cart.update.ajax');

    Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('cart.destroy');
    // -----------------------------

    // Profil
    Route::get('/profile', [CustomAuthController::class, 'showProfile'])->name('profile.edit');
    Route::patch('/profile/info', [CustomAuthController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [CustomAuthController::class, 'updatePassword'])->name('password.update');

    // ====================================================
    // MARKET CHAT ROUTES (UPDATED)
    // ====================================================
    
    // Halaman List Chat (Inbox)
    Route::get('/chat', [MarketChatController::class, 'getChatList'])->name('chat.index');
    
    // Halaman Detail Chat (Room)
    Route::get('/chat/detail/{userId}', [MarketChatController::class, 'show'])->name('chat.show');

    // [BARU] Route khusus klik dari Produk (Jembatan ke chat.show)
    Route::get('/chat/product/{id}', [MarketChatController::class, 'chatWithProduct'])->name('chat.product');

    // API Internal Chat (AJAX untuk JS)
    Route::get('/ajax/chat/messages/{receiverId}', [MarketChatController::class, 'getMessages'])->name('ajax.chat.messages');
    Route::post('/ajax/chat/send', [MarketChatController::class, 'sendMessage'])->name('ajax.chat.send');
    
    // [TAMBAHAN BARU] Route khusus untuk set offline saat tutup tab
    Route::post('/chat/offline', [MarketChatController::class, 'setOffline'])->name('chat.offline');
    
    // ====================================================

    // Pesanan & Payment
    Route::get('/payment-finish', [CheckoutController::class, 'paymentFinish'])->name('payment.finish');
    Route::match(['post', 'put'], '/pesanan/{id}/cancel', [KonsumenPesanan::class, 'cancel'])->name('pesanan.cancel');
    Route::patch('/pesanan/{id}/selesai', [KonsumenPesanan::class, 'selesai'])->name('pesanan.selesai');

    // --- IOT SMART GARDEN (PEKEBUN & GLOBAL AUTH) ---
    Route::post('/layanan/claim', [IotController::class, 'claimDevice'])->name('layanan.claim');
    Route::get('/layanan/devices/template', [IotController::class, 'downloadTemplate'])->name('layanan.template');
    Route::post('/layanan/devices/upload', [IotController::class, 'uploadDevices'])->name('layanan.upload');
    Route::put('/layanan/devices/{id}', [IotController::class, 'updateDevice'])->name('layanan.update');
    Route::delete('/layanan/devices/{id}', [IotController::class, 'destroyDevice'])->name('layanan.destroy');
    Route::post('/iot/toggle/{id}', [IotController::class, 'togglePump'])->name('iot.toggle');
    Route::post('/iot/auto/{id}', [IotController::class, 'setAuto'])->name('iot.auto');
    
    // [FIXED] Menambahkan Route Manual yang sebelumnya hilang
    Route::post('/iot/manual/{id}', [IotController::class, 'manual'])->name('iot.manual');

    // [TAMBAHAN] Rute Khusus untuk AJAX Real-Time Data (Tanpa Refresh)
    Route::get('/iot/data/{serial_number}', [IotController::class, 'getLatestData'])->name('iot.data');

    // Redirect Dashboard
    Route::get('/dashboard', function () {
        $role = Auth::user()->role;
        switch ($role) {
            case 'admin':
                return redirect()->route('admin.dashboard');
            case 'pekebun':
                return redirect()->route('portal.index'); // → Portal
            case 'user':
                return redirect()->route('homepage');
            default:
                return redirect('/');
        }
    })->name('dashboard');

    // Verifikasi Email
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return back()->with('status', 'verification-link-sent');
    })->middleware(['throttle:6,1'])->name('verification.send');


    // ====================================================
    // GROUP ROUTES BERDASARKAN ROLE
    // ====================================================

    // 1. ADMIN ROUTES
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/api/notifikasi', [AdminController::class, 'cekNotifikasi'])->name('api.notifikasi');
        Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');
        Route::resource('konten-edukasi', AdminKontenEdukasi::class);
        Route::get('/users/petani', [AdminUserController::class, 'listPetani'])->name('users.petani');
        Route::get('/users/konsumen', [AdminUserController::class, 'listKonsumen'])->name('users.konsumen');
        Route::resource('users', AdminUserController::class);
        Route::get('/inbox', [KontakController::class, 'index'])->name('kontak.index');
        Route::delete('/inbox/{id}', [KontakController::class, 'destroy'])->name('kontak.destroy');

        // Audit Trail (Monitoring Aktivitas Pengguna)
        Route::get('/audit-trail', [AdminAuditTrailController::class, 'index'])->name('audit-trail.index');
        Route::get('/audit-trail/export', [AdminAuditTrailController::class, 'export'])->name('audit-trail.export');
        Route::get('/audit-trail/{auditTrail}', [AdminAuditTrailController::class, 'show'])->name('audit-trail.show');
    });

    // 2. PETANI ROUTES (existing — tetap dipertahankan)
    Route::middleware(['role:pekebun'])->prefix('petani')->name('petani.')->group(function () {
        Route::get('/dashboard', [PetaniDashboard::class, 'index'])->name('dashboard');
        Route::resource('produk', PetaniProduk::class);
        Route::resource('pesanan', PetaniPesananController::class)->only(['index', 'show', 'update']);
        Route::post('/pesanan/{id}/timbangan', [PetaniPesananController::class, 'inputTimbangan'])->name('pesanan.timbangan');
        Route::get('/midtrans', [PetaniMidtransController::class, 'index'])->name('midtrans.index');
        Route::post('/midtrans', [PetaniMidtransController::class, 'update'])->name('midtrans.update');
        Route::get('/scan', [PetaniScanController::class, 'index'])->name('scan.index');
        Route::post('/scan/verify', [PetaniScanController::class, 'verify'])->name('scan.verify');
        Route::get('/dompet', fn() => redirect()->route('petani.midtrans.index')->with('info', 'Sistem dompet internal sudah tidak digunakan. Pembayaran dari konsumen kini langsung masuk ke akun Midtrans Anda.'))->name('dompet.index');
        Route::get('/iot', fn() => redirect()->route('layanan.index'))->name('iot.index');
    });

    // 3. KONSUMEN ROUTES
    Route::middleware(['role:user'])->prefix('konsumen')->name('konsumen.')->group(function () {
        Route::resource('pesanan', KonsumenPesanan::class)->only(['index', 'show', 'destroy']);
        Route::put('/pesanan/{id}/cancel', [KonsumenPesanan::class, 'cancel'])->name('pesanan.cancel');
        Route::patch('/pesanan/{id}/selesai', [KonsumenPesanan::class, 'selesai'])->name('pesanan.selesai');
        Route::post('/pesanan/{id}/bayar-pelunasan', [KonsumenPesanan::class, 'bayarPelunasan'])->name('pesanan.bayar-pelunasan');
        Route::post('/pesanan/{id}/refresh-snap-token', [KonsumenPesanan::class, 'refreshSnapToken'])->name('pesanan.refresh-snap-token');
    });

    // E-Kwitansi dengan QR Code (Bisa diakses oleh Konsumen pemilik, Pekebun penjual, & Admin)
    Route::get('/konsumen/pesanan/{id}/kwitansi', [KonsumenPesanan::class, 'kwitansi'])
        ->middleware('auth')
        ->name('konsumen.pesanan.kwitansi');
    Route::get('/petani/pesanan/{id}/kwitansi', [KonsumenPesanan::class, 'kwitansi'])
        ->middleware(['auth', 'role:pekebun'])
        ->name('petani.pesanan.kwitansi');

    // ====================================================
    // PORTAL ROUTES (role: petani)
    // ====================================================
    Route::middleware(['role:pekebun'])->prefix('portal')->name('portal.')->group(function () {

        // ── Portal Selection ──────────────────────────────────
        Route::get('/', [PortalController::class, 'index'])->name('index');

        // ── Portal Pembibitan (PMB) ───────────────────────────
        Route::prefix('pembibitan')->name('pembibitan.')->group(function () {
            Route::get('/', [PmbDashboardController::class, 'index'])->name('dashboard');

            // Data Bibit
            Route::get('/bibit', [PmbBibitController::class, 'index'])->name('bibit.index');
            Route::get('/bibit/create', [PmbBibitController::class, 'create'])->name('bibit.create');
            Route::post('/bibit', [PmbBibitController::class, 'store'])->name('bibit.store');
            Route::get('/bibit/{bibit}/edit', [PmbBibitController::class, 'edit'])->name('bibit.edit');
            Route::put('/bibit/{bibit}', [PmbBibitController::class, 'update'])->name('bibit.update');
            Route::delete('/bibit/{bibit}', [PmbBibitController::class, 'destroy'])->name('bibit.destroy');
            Route::get('/bibit/{bibit}/tanam', [PmbBibitController::class, 'tanamCreate'])->name('bibit.tanam.create');
            Route::post('/bibit/{bibit}/tanam', [PmbBibitController::class, 'tanamStore'])->name('bibit.tanam.store');

            // Pengadaan
            Route::get('/pengadaan', [PmbPengadaanController::class, 'index'])->name('pengadaan.index');
            Route::get('/pengadaan/create', [PmbPengadaanController::class, 'create'])->name('pengadaan.create');
            Route::post('/pengadaan', [PmbPengadaanController::class, 'store'])->name('pengadaan.store');
            Route::get('/pengadaan/{pengadaan}/edit', [PmbPengadaanController::class, 'edit'])->name('pengadaan.edit');
            Route::put('/pengadaan/{pengadaan}', [PmbPengadaanController::class, 'update'])->name('pengadaan.update');
            Route::delete('/pengadaan/{pengadaan}', [PmbPengadaanController::class, 'destroy'])->name('pengadaan.destroy');

            // Hasil Okulasi
            Route::get('/okulasi', [PmbOkulasiController::class, 'index'])->name('okulasi.index');
            Route::get('/okulasi/create', [PmbOkulasiController::class, 'create'])->name('okulasi.create');
            Route::post('/okulasi', [PmbOkulasiController::class, 'store'])->name('okulasi.store');
            Route::get('/okulasi/{okulasi}/edit', [PmbOkulasiController::class, 'edit'])->name('okulasi.edit');
            Route::put('/okulasi/{okulasi}', [PmbOkulasiController::class, 'update'])->name('okulasi.update');
            Route::delete('/okulasi/{okulasi}', [PmbOkulasiController::class, 'destroy'])->name('okulasi.destroy');

            // Monitoring
            Route::get('/monitoring', [PmbMonitoringController::class, 'index'])->name('monitoring.index');
            Route::get('/monitoring/create', [PmbMonitoringController::class, 'create'])->name('monitoring.create');
            Route::post('/monitoring', [PmbMonitoringController::class, 'store'])->name('monitoring.store');
            Route::get('/monitoring/{monitoring}/edit', [PmbMonitoringController::class, 'edit'])->name('monitoring.edit');
            Route::put('/monitoring/{monitoring}', [PmbMonitoringController::class, 'update'])->name('monitoring.update');
            Route::delete('/monitoring/{monitoring}', [PmbMonitoringController::class, 'destroy'])->name('monitoring.destroy');

            // Jadwal
            Route::get('/jadwal', [PmbJadwalController::class, 'index'])->name('jadwal.index');
            Route::get('/jadwal/create', [PmbJadwalController::class, 'create'])->name('jadwal.create');
            Route::post('/jadwal', [PmbJadwalController::class, 'store'])->name('jadwal.store');
            Route::get('/jadwal/{jadwal}/edit', [PmbJadwalController::class, 'edit'])->name('jadwal.edit');
            Route::put('/jadwal/{jadwal}', [PmbJadwalController::class, 'update'])->name('jadwal.update');
            Route::delete('/jadwal/{jadwal}', [PmbJadwalController::class, 'destroy'])->name('jadwal.destroy');
            Route::patch('/jadwal/{jadwal}/selesai', [PmbJadwalController::class, 'selesai'])->name('jadwal.selesai');

            // Riwayat Perkembangan Bibit (berbasis Audit Trail)
            Route::get('/riwayat-perkembangan', [PmbRiwayatController::class, 'index'])->name('riwayat.index');

            // Katalog Daun
            Route::get('/katalog-daun', [PmbKatalogDaunController::class, 'index'])->name('katalog.index');
            Route::get('/katalog-daun/create', [PmbKatalogDaunController::class, 'create'])->name('katalog.create');
            Route::post('/katalog-daun', [PmbKatalogDaunController::class, 'store'])->name('katalog.store');
            Route::get('/katalog-daun/{katalog}/edit', [PmbKatalogDaunController::class, 'edit'])->name('katalog.edit');
            Route::put('/katalog-daun/{katalog}', [PmbKatalogDaunController::class, 'update'])->name('katalog.update');
            Route::delete('/katalog-daun/{katalog}', [PmbKatalogDaunController::class, 'destroy'])->name('katalog.destroy');

            // Laporan
            Route::get('/laporan', [PmbLaporanController::class, 'index'])->name('laporan');
        });

        // ── Portal Pertumbuhan ────────────────────────────────
        Route::prefix('pertumbuhan')->name('pertumbuhan.')->group(function () {
            Route::get('/', [PertumbuhanController::class, 'dashboard'])->name('dashboard');

            // Data Pohon
            Route::get('/pohon', [PertumbuhanController::class, 'pohonIndex'])->name('pohon.index');
            Route::get('/pohon/create', [PertumbuhanController::class, 'pohonCreate'])->name('pohon.create');
            Route::post('/pohon', [PertumbuhanController::class, 'pohonStore'])->name('pohon.store');
            Route::get('/pohon/{pohon}/edit', [PertumbuhanController::class, 'pohonEdit'])->name('pohon.edit');
            Route::put('/pohon/{pohon}', [PertumbuhanController::class, 'pohonUpdate'])->name('pohon.update');
            Route::delete('/pohon/{pohon}', [PertumbuhanController::class, 'pohonDestroy'])->name('pohon.destroy');

            // Fase
            Route::get('/fase', [PertumbuhanController::class, 'fase'])->name('fase');

            // Monitoring
            Route::get('/monitoring', [PertumbuhanController::class, 'monitoringIndex'])->name('monitoring.index');
            Route::get('/monitoring/create', [PertumbuhanController::class, 'monitoringCreate'])->name('monitoring.create');
            Route::post('/monitoring', [PertumbuhanController::class, 'monitoringStore'])->name('monitoring.store');
            Route::get('/monitoring/{monitoring}/edit', [PertumbuhanController::class, 'monitoringEdit'])->name('monitoring.edit');
            Route::put('/monitoring/{monitoring}', [PertumbuhanController::class, 'monitoringUpdate'])->name('monitoring.update');
            Route::delete('/monitoring/{monitoring}', [PertumbuhanController::class, 'monitoringDestroy'])->name('monitoring.destroy');

            // Jadwal
            Route::get('/jadwal', [PertumbuhanController::class, 'jadwalIndex'])->name('jadwal.index');
            Route::get('/jadwal/create', [PertumbuhanController::class, 'jadwalCreate'])->name('jadwal.create');
            Route::post('/jadwal', [PertumbuhanController::class, 'jadwalStore'])->name('jadwal.store');
            Route::get('/jadwal/{jadwal}/edit', [PertumbuhanController::class, 'jadwalEdit'])->name('jadwal.edit');
            Route::put('/jadwal/{jadwal}', [PertumbuhanController::class, 'jadwalUpdate'])->name('jadwal.update');
            Route::delete('/jadwal/{jadwal}', [PertumbuhanController::class, 'jadwalDestroy'])->name('jadwal.destroy');
            Route::patch('/jadwal/{jadwal}/selesai', [PertumbuhanController::class, 'jadwalSelesai'])->name('jadwal.selesai');

            // Laporan
            Route::get('/laporan', [PertumbuhanController::class, 'laporan'])->name('laporan');
        });

        // ── Portal Manajemen Kebun ────────────────────────────
        Route::prefix('manajemen')->name('manajemen.')->group(function () {
            Route::get('/', [ManajemenController::class, 'dashboard'])->name('dashboard');

            // Lahan
            Route::get('/lahan', [ManajemenController::class, 'lahanIndex'])->name('lahan.index');
            Route::get('/lahan/create', [ManajemenController::class, 'lahanCreate'])->name('lahan.create');
            Route::post('/lahan', [ManajemenController::class, 'lahanStore'])->name('lahan.store');
            Route::get('/lahan/{lahan}/edit', [ManajemenController::class, 'lahanEdit'])->name('lahan.edit');
            Route::put('/lahan/{lahan}', [ManajemenController::class, 'lahanUpdate'])->name('lahan.update');
            Route::delete('/lahan/{lahan}', [ManajemenController::class, 'lahanDestroy'])->name('lahan.destroy');

            // Stok
            Route::get('/stok', [ManajemenController::class, 'stokIndex'])->name('stok.index');
            Route::get('/stok/create', [ManajemenController::class, 'stokCreate'])->name('stok.create');
            Route::post('/stok', [ManajemenController::class, 'stokStore'])->name('stok.store');
            Route::get('/stok/{stok}/edit', [ManajemenController::class, 'stokEdit'])->name('stok.edit');
            Route::put('/stok/{stok}', [ManajemenController::class, 'stokUpdate'])->name('stok.update');
            Route::delete('/stok/{stok}', [ManajemenController::class, 'stokDestroy'])->name('stok.destroy');

            // Panen
            Route::get('/panen', [ManajemenController::class, 'panenIndex'])->name('panen.index');
            Route::get('/panen/create', [ManajemenController::class, 'panenCreate'])->name('panen.create');
            Route::post('/panen', [ManajemenController::class, 'panenStore'])->name('panen.store');
            Route::get('/panen/{panen}/edit', [ManajemenController::class, 'panenEdit'])->name('panen.edit');
            Route::put('/panen/{panen}', [ManajemenController::class, 'panenUpdate'])->name('panen.update');
            Route::delete('/panen/{panen}', [ManajemenController::class, 'panenDestroy'])->name('panen.destroy');

            // Biaya
            Route::get('/biaya', [ManajemenController::class, 'biayaIndex'])->name('biaya.index');
            Route::get('/biaya/create', [ManajemenController::class, 'biayaCreate'])->name('biaya.create');
            Route::post('/biaya', [ManajemenController::class, 'biayaStore'])->name('biaya.store');
            Route::get('/biaya/{biaya}/edit', [ManajemenController::class, 'biayaEdit'])->name('biaya.edit');
            Route::put('/biaya/{biaya}', [ManajemenController::class, 'biayaUpdate'])->name('biaya.update');
            Route::delete('/biaya/{biaya}', [ManajemenController::class, 'biayaDestroy'])->name('biaya.destroy');

            // Jadwal
            Route::get('/jadwal', [ManajemenController::class, 'jadwalIndex'])->name('jadwal.index');
            Route::get('/jadwal/create', [ManajemenController::class, 'jadwalCreate'])->name('jadwal.create');
            Route::post('/jadwal', [ManajemenController::class, 'jadwalStore'])->name('jadwal.store');
            Route::get('/jadwal/{jadwal}/edit', [ManajemenController::class, 'jadwalEdit'])->name('jadwal.edit');
            Route::put('/jadwal/{jadwal}', [ManajemenController::class, 'jadwalUpdate'])->name('jadwal.update');
            Route::delete('/jadwal/{jadwal}', [ManajemenController::class, 'jadwalDestroy'])->name('jadwal.destroy');
            Route::patch('/jadwal/{jadwal}/selesai', [ManajemenController::class, 'jadwalSelesai'])->name('jadwal.selesai');

            // Laporan
            Route::get('/laporan', [ManajemenController::class, 'laporan'])->name('laporan');
        });

        // ── Portal Marketplace ────────────────────────────────
        Route::prefix('marketplace')->name('marketplace.')->group(function () {
            Route::get('/', [MarketplacePortalController::class, 'dashboard'])->name('dashboard');
        });
    });

});

/*
|--------------------------------------------------------------------------
| ASSET & STORAGE FALLBACK ROUTES (CPANEL HOSTING COMPATIBILITY)
|--------------------------------------------------------------------------
| Memastikan semua gambar static, asset build Vite, dan gambar storage
| tetap muncul sempurna di cPanel hosting agrismart.my.id
*/

// 1. Fallback untuk file storage jika symlink cPanel belum ada / terputus
Route::get('/storage/{path}', function ($path) {
    $cleanPath = str_replace(['..', "\0"], '', $path);

    if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
        abort(404);
    }

    $filePath = \Illuminate\Support\Facades\Storage::disk('public')->path($cleanPath);

    if (is_dir($filePath)) {
        abort(404);
    }

    $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeType = match ($extension) {
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'pdf' => 'application/pdf',
        default => mime_content_type($filePath) ?: 'application/octet-stream',
    };

    return response()->file($filePath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*');

// 2. Fallback untuk file images static jika belum disalin ke public_html
Route::get('/images/{path}', function ($path) {
    $cleanPath = str_replace(['..', "\0"], '', $path);

    $filePath = public_path('images/' . $cleanPath);
    if (!file_exists($filePath) || is_dir($filePath)) {
        $filePath = base_path('public/images/' . $cleanPath);
    }

    if (!file_exists($filePath) || is_dir($filePath)) {
        abort(404);
    }

    $mimeType = mime_content_type($filePath) ?: 'application/octet-stream';

    return response()->file($filePath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*');

// 3. Fallback untuk asset Vite build jika belum disalin ke public_html
Route::get('/build/{path}', function ($path) {
    $cleanPath = str_replace(['..', "\0"], '', $path);

    $filePath = public_path('build/' . $cleanPath);
    if (!file_exists($filePath) || is_dir($filePath)) {
        $filePath = base_path('public/build/' . $cleanPath);
    }

    if (!file_exists($filePath) || is_dir($filePath)) {
        abort(404);
    }

    $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeType = match ($extension) {
        'css' => 'text/css',
        'js' => 'application/javascript',
        'json' => 'application/json',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        default => mime_content_type($filePath) ?: 'application/octet-stream',
    };

    return response()->file($filePath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->where('path', '.*');

// 4. Helper satu-klik untuk membuat symlink storage di cPanel
Route::get('/link-storage', function () {
    $target = storage_path('app/public');
    $link = public_path('storage');

    if (file_exists($link)) {
        return response()->json([
            'status' => 'success',
            'message' => 'Link storage sudah ada di: ' . $link,
            'target' => $target,
            'fallback_active' => true,
        ]);
    }

    if (function_exists('symlink')) {
        try {
            if (@symlink($target, $link)) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Berhasil membuat symlink storage ke: ' . $link,
                    'target' => $target,
                    'fallback_active' => true,
                ]);
            }
        } catch (\Throwable $e) {
            // Lanjut ke pesan info
        }
    }

    return response()->json([
        'status' => 'info',
        'message' => 'Fungsi symlink() dinonaktifkan oleh penyedia hosting (kebijakan keamanan standar shared hosting). Jangan khawatir! Fallback route /storage/ sudah aktif 100% sehingga semua gambar produk, edukasi, dan profil tetap otomatis muncul di browser.',
        'target' => $target,
        'link' => $link,
        'fallback_active' => true,
    ]);
});

// 5. Helper satu-klik untuk menjalankan migrasi database di cPanel (tanpa perlu SSH)
Route::get('/run-migrate', function () {
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('produk')) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('produk', 'satuan')) {
                \Illuminate\Support\Facades\Schema::table('produk', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('satuan')->default('pcs')->nullable()->after('harga');
                });
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('produk', 'tipe_produk')) {
                \Illuminate\Support\Facades\Schema::table('produk', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('tipe_produk')->default('ready_stock')->nullable()->after('stok');
                });
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('produk', 'estimasi_panen')) {
                \Illuminate\Support\Facades\Schema::table('produk', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('estimasi_panen')->nullable()->after('tipe_produk');
                });
            }
        }

        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $output = \Illuminate\Support\Facades\Artisan::output();
        return response()->json([
            'status' => 'success',
            'message' => 'Migrasi dan perbaikan schema database berhasil dijalankan!',
            'output' => $output,
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'Gagal menjalankan migrasi: ' . $e->getMessage(),
        ], 500);
    }
});