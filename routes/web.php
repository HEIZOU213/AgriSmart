<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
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
use App\Http\Controllers\ADM\AdmAuditLogHashController as AdminAuditLogHashController;
use App\Http\Controllers\ADM\AdmAuditTrailController as AdminAuditTrailController;
use App\Http\Controllers\ADM\AdmController as AdminController;
use App\Http\Controllers\ADM\AdmDashboardController as AdminDashboard;
use App\Http\Controllers\ADM\AdmEdukasiController as AdminKontenEdukasi;
use App\Http\Controllers\ADM\AdmManajemenController as AdminManajemenController;
use App\Http\Controllers\ADM\AdmUserController as AdminUserController;

// PMB (Pembibitan)
use App\Http\Controllers\PMB\PmbBibitController;
use App\Http\Controllers\PMB\PmbDashboardController;
use App\Http\Controllers\PMB\PmbJadwalController;
use App\Http\Controllers\PMB\PmbLaporanController;
use App\Http\Controllers\PMB\PmbMonitoringController;
use App\Http\Controllers\PMB\PmbOkulasiController;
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
Route::view('/aplikasi-mobile', 'mobile-app')->name('mobile.app');
Route::get('/unduh-apk', function () {
    $configuredUrl = trim((string) config('app.mobile_app_download_url', ''));
    if ($configuredUrl !== '') {
        return redirect()->away($configuredUrl);
    }

    $apkPath = public_path('downloads/agrismart-mobile.apk');
    abort_unless(is_file($apkPath), 404, 'File installer APK belum tersedia.');

    return response()->download($apkPath, 'AgriSmart-Mobile.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('mobile.app.download');

// Pembelian & Katalog Produk Web diarahkan ke Informasi Download Aplikasi Mobile
Route::get('/produk', fn() => redirect()->route('mobile.app'))->name('produk.index');
Route::get('/produk/{id}', fn() => redirect()->route('mobile.app'))->whereNumber('id')->name('produk.show');

// --- LAYANAN SMART GARDEN IOT (FRONTEND BARU) ---
Route::get('/layanan/smart-garden', [IotController::class, 'serviceIndex'])->name('layanan.index');
Route::get('/layanan/smart-garden/{serial_number}', [IotController::class, 'serviceShow'])->name('layanan.show');

// Form Kontak
Route::get('/kontak', [KontakController::class, 'show'])->name('kontak.show');
Route::post('/kontak', [KontakController::class, 'store'])->middleware('throttle:5,1')->name('kontak.store');

// --- AUTHENTICATION (GOOGLE SOCIALITE - WEB & MOBILE HYBRID) ---
$resolveGoogleCallbackUrl = function (Request $request): string {
    $configured = trim((string) config('services.google.redirect'));
    $host = $request->getHost();
    if (!in_array($host, ['127.0.0.1', 'localhost'], true)) {
        $isHttps = $request->isSecure()
            || str_starts_with(strtolower((string) $request->header('X-Forwarded-Proto', '')), 'https')
            || str_contains($host, 'agrismart.my.id');
        return ($isHttps ? 'https' : $request->getScheme()) . '://' . $request->getHttpHost() . '/auth/callback';
    }
    return $configured !== '' ? $configured : ($request->getSchemeAndHttpHost() . '/auth/callback');
};

Route::get('/auth/google/redirect', function (Request $request) use ($resolveGoogleCallbackUrl) {
    $isMobile = $request->query('mobile') == '1' || $request->has('mobile');
    $callbackUrl = $resolveGoogleCallbackUrl($request);

    if ($isMobile) {
        if (Auth::check()) {
            Auth::logout();
        }
        session(['is_mobile_app' => true]);
        session()->save();
        Cookie::queue(Cookie::make('is_mobile_app', '1', 15, '/', null, false, false));

        return Socialite::driver('google')
            ->redirectUrl($callbackUrl)
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    if (Auth::check()) {
        return redirect('/dashboard');
    }

    return Socialite::driver('google')
        ->redirectUrl($callbackUrl)
        ->redirect();
})->name('socialite.google.redirect');

Route::get('/auth/callback', function (Request $request) use ($resolveGoogleCallbackUrl) {
    $isMobile = session('is_mobile_app') || $request->cookie('is_mobile_app') == '1' || $request->query('mobile') == '1';
    $callbackUrl = $resolveGoogleCallbackUrl($request);

    if ($request->has('error')) {
        if ($isMobile) {
            return redirect(url('/auth/google/mobile-failed?error=' . urlencode('Login Google dibatalkan oleh pengguna.')));
        }
        return redirect('/login')->withErrors(['socialite' => 'Otentikasi Google dibatalkan. Silakan coba lagi.']);
    }

    try {
        try {
            $socialiteUser = Socialite::driver('google')->redirectUrl($callbackUrl)->user();
        } catch (\Laravel\Socialite\Two\InvalidStateException $stateEx) {
            if ($isMobile) {
                $socialiteUser = Socialite::driver('google')->redirectUrl($callbackUrl)->stateless()->user();
            } else {
                throw $stateEx;
            }
        }
    } catch (\Exception $e) {
        if ($isMobile) {
            return redirect(url('/auth/google/mobile-failed?error=' . urlencode('Otentikasi Google gagal. Silakan coba lagi.')));
        }
        return redirect('/login')->withErrors(['socialite' => 'Otentikasi Google gagal. Silakan coba lagi.']);
    }

    $email = $socialiteUser->getEmail();
    $googleId = $socialiteUser->getId();
    $provider = 'google';

    $user = User::where('email', $email)->first();

    if ($user && $user->adalahAkunUjiChatbot()) {
        // Akun khusus pengujian chatbot bukan untuk login manusia.
        if ($isMobile) {
            return redirect(url('/auth/google/mobile-failed?error=' . urlencode('Otentikasi Google gagal. Silakan coba lagi.')));
        }
        return redirect('/login')->withErrors(['socialite' => 'Otentikasi Google gagal. Silakan coba lagi.']);
    }

    if ($user) {
        if ($isMobile && $user->role === 'admin') {
            return redirect(url('/auth/google/mobile-failed?error=' . urlencode('Akun Admin dilarang masuk melalui aplikasi mobile.')));
        }
        $user->provider = $provider;
        $user->provider_id = $googleId;
        if (!empty($socialiteUser->getAvatar()) && (empty($user->foto_profil) || str_starts_with($user->foto_profil, 'http'))) {
            $user->foto_profil = $socialiteUser->getAvatar();
        }
        if (empty($user->email_verified_at)) {
            $user->email_verified_at = now();
        }
        $user->save();
    } else {
        $user = User::create([
            'name' => $socialiteUser->getName() ?? explode('@', $email)[0],
            'email' => $email,
            'provider' => $provider,
            'provider_id' => $googleId,
            'foto_profil' => $socialiteUser->getAvatar(),
            'role' => 'user',
            'password' => null,
        ]);
        $user->email_verified_at = now();
        $user->save();
    }

    if ($isMobile) {
        session()->forget('is_mobile_app');
        Cookie::queue(Cookie::forget('is_mobile_app'));

        $code = \Illuminate\Support\Str::random(48);
        \Illuminate\Support\Facades\Cache::put("google_mobile_code:{$code}", $user->id, now()->addMinutes(3));

        return redirect(url('/auth/google/mobile-success?code=' . urlencode($code)));
    }

    Auth::login($user, true);
    \App\Services\AuditTrailService::logLogin($user, 'google_oauth', request());
    return redirect('/dashboard');
})->name('socialite.google.callback');

Route::get('/auth/google/mobile-success', function (Request $request) {
    $code = (string) $request->query('code', '');
    $deepLink = 'agrismart://auth/google/success' . ($code !== '' ? '?code=' . urlencode($code) : '');
    $safeDeepLink = htmlspecialchars($deepLink, ENT_QUOTES, 'UTF-8');
    $jsDeepLink = json_encode($deepLink);
    return response('<!DOCTYPE html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login Berhasil</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#F8FAFC;text-align:center}.card{background:#fff;padding:32px 24px;border-radius:20px;box-shadow:0 4px 15px rgba(0,0,0,0.06);max-width:320px;width:90%}.icon{width:56px;height:56px;background:#DCFCE7;color:#15803D;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 16px;font-weight:bold}h3{color:#0F172A;margin:0 0 8px}p{color:#64748B;font-size:13px;margin:0 0 18px}.btn{display:inline-block;background:#15803D;color:#fff;text-decoration:none;font-weight:bold;padding:12px 20px;border-radius:12px;font-size:14px}</style></head><body><div class="card"><div class="icon">&#10003;</div><h3>Login Google Berhasil</h3><p>Sedang mengarahkan kembali ke aplikasi AgriSmart...</p><a class="btn" href="' . $safeDeepLink . '">Buka Aplikasi AgriSmart</a></div><script>setTimeout(function(){ window.location.href = ' . $jsDeepLink . '; }, 250);</script></body></html>', 200, ['Content-Type' => 'text/html']);
})->name('socialite.google.mobile.success');

Route::get('/auth/google/mobile-failed', function (Request $request) {
    $rawError = (string) $request->query('error', 'Login Google dibatalkan atau gagal.');
    $error = htmlspecialchars($rawError, ENT_QUOTES, 'UTF-8');
    $deepLink = 'agrismart://auth/google/failed?error=' . urlencode($rawError);
    $safeDeepLink = htmlspecialchars($deepLink, ENT_QUOTES, 'UTF-8');
    $jsDeepLink = json_encode($deepLink);
    return response('<!DOCTYPE html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login Gagal</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#F8FAFC;text-align:center}.card{background:#fff;padding:32px 24px;border-radius:20px;box-shadow:0 4px 15px rgba(0,0,0,0.06);max-width:320px;width:90%}.icon{width:56px;height:56px;background:#FEE2E2;color:#DC2626;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 16px;font-weight:bold}h3{color:#0F172A;margin:0 0 8px}p{color:#64748B;font-size:13px;margin:0 0 18px}.btn{display:inline-block;background:#DC2626;color:#fff;text-decoration:none;font-weight:bold;padding:12px 20px;border-radius:12px;font-size:14px}</style></head><body><div class="card"><div class="icon">&#10005;</div><h3>Login Google Gagal</h3><p>' . $error . '</p><a class="btn" href="' . $safeDeepLink . '">Kembali ke Aplikasi</a></div><script>setTimeout(function(){ window.location.href = ' . $jsDeepLink . '; }, 400);</script></body></html>', 200, ['Content-Type' => 'text/html']);
})->name('socialite.google.mobile.failed');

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
});

/*
|--------------------------------------------------------------------------
| BAGIAN 2: RUTE TERPROTEKSI (WAJIB LOGIN)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {

    // Kode sekali pakai untuk sesi web (Mobile WebView Bridge) -> ditukar di POST /api/auth/google/exchange-code
    Route::get('/auth/current-user-token', function (Request $request) {
        $user = Auth::user();
        if ($user->role === 'admin') {
            return response()->json(['success' => false, 'message' => 'Akun Admin dilarang masuk melalui aplikasi mobile.'], 403);
        }
        $code = \Illuminate\Support\Str::random(48);
        \Illuminate\Support\Facades\Cache::put("google_mobile_code:{$code}", $user->id, now()->addMinutes(3));

        return response()->json([
            'success' => true,
            'code' => $code,
        ]);
    })->name('auth.current.token')->middleware('throttle:10,1');

    // Logout
    Route::post('/logout', [CustomAuthController::class, 'logout'])->name('logout');

    // --- [BARU] LOGIKA REDIRECT LOGIN KHUSUS HALAMAN LAYANAN ---
    Route::get('/layanan-auth-redirect', function () {
        return redirect()->route('layanan.index');
    })->name('layanan.auth.check');
    // ------------------------------------------------------------

    // Keranjang & Checkout Web diarahkan ke Informasi Download Aplikasi Mobile
    Route::get('/checkout', fn() => redirect()->route('mobile.app'))->name('checkout.index');
    Route::post('/checkout', fn() => redirect()->route('mobile.app'))->name('checkout.store');

    // --- ROUTES CART (REDIRECT TO MOBILE APP INFO) ---
    Route::get('/cart', fn() => redirect()->route('mobile.app'))->name('cart.index');
    Route::post('/cart/add/{id}', fn() => redirect()->route('mobile.app'))->name('cart.store');
    Route::post('/cart/update-quantity/{id}', fn() => response()->json(['redirect' => route('mobile.app')], 410))->name('cart.update.ajax');
    Route::delete('/cart/{id}', fn() => redirect()->route('mobile.app'))->name('cart.destroy');
    // -----------------------------

    // Profil
    Route::get('/profile', [CustomAuthController::class, 'showProfile'])->name('profile.edit');
    Route::patch('/profile/info', [CustomAuthController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [CustomAuthController::class, 'updatePassword'])->name('password.update');

    // Notifikasi (Admin & Petani/Pekebun)
    Route::get('/notifikasi', [\App\Http\Controllers\NotifikasiWebController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/json', [\App\Http\Controllers\NotifikasiWebController::class, 'feed'])->name('notifikasi.json');
    Route::post('/notifikasi/{notifikasi}/read', [\App\Http\Controllers\NotifikasiWebController::class, 'markRead'])->name('notifikasi.read');
    Route::post('/notifikasi/read-all', [\App\Http\Controllers\NotifikasiWebController::class, 'markAllRead'])->name('notifikasi.read-all');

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
            case 'admin_mnj':
                return redirect()->route('admin-mnj.dashboard');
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

        // Audit Log Hash Chain (Tabel Terpisah audit_logs untuk Modul MNJ)
        Route::get('/audit-log', [AdminAuditLogHashController::class, 'index'])->name('audit-log.index');
        Route::post('/audit-log/verify', [AdminAuditLogHashController::class, 'verify'])->name('audit-log.verify');
        Route::get('/audit-log/export', [AdminAuditLogHashController::class, 'export'])->name('audit-log.export');
        Route::get('/audit-log/{auditLog}', [AdminAuditLogHashController::class, 'show'])->name('audit-log.show');

        // Laporan Manajemen Kebun (MNJ — sesuai Use Case Diagram: Admin Melihat Laporan)
        Route::get('/laporan-mnj', [AdminManajemenController::class, 'laporan'])->name('laporan-mnj');
        Route::get('/laporan-mnj/export', [AdminManajemenController::class, 'laporanExport'])->name('laporan-mnj.export');

        // ── Chatbot: kelola intent, dataset pertanyaan, knowledge base ──
        Route::prefix('chatbot')->name('chatbot.')->group(function () {
            $c = \App\Http\Controllers\ADM\ChatbotController::class;
            Route::get('/', [$c, 'index'])->name('index');
            Route::get('/intent/create', [$c, 'intentCreate'])->name('intent.create');
            Route::post('/intent', [$c, 'intentStore'])->name('intent.store');
            Route::get('/intent/{id}/edit', [$c, 'intentEdit'])->whereNumber('id')->name('intent.edit');
            Route::put('/intent/{id}', [$c, 'intentUpdate'])->whereNumber('id')->name('intent.update');
            Route::delete('/intent/{id}', [$c, 'intentDestroy'])->whereNumber('id')->name('intent.destroy');
            Route::get('/dataset', [$c, 'datasetIndex'])->name('dataset.index');
            Route::get('/dataset/create', [$c, 'datasetCreate'])->name('dataset.create');
            Route::post('/dataset', [$c, 'datasetStore'])->name('dataset.store');
            Route::get('/dataset/{id}/edit', [$c, 'datasetEdit'])->whereNumber('id')->name('dataset.edit');
            Route::put('/dataset/{id}', [$c, 'datasetUpdate'])->whereNumber('id')->name('dataset.update');
            Route::delete('/dataset/{id}', [$c, 'datasetDestroy'])->whereNumber('id')->name('dataset.destroy');
            Route::get('/kb/{idIntent}/edit', [$c, 'kbEdit'])->whereNumber('idIntent')->name('kb.edit');
            Route::put('/kb/{idIntent}', [$c, 'kbUpdate'])->whereNumber('idIntent')->name('kb.update');
            Route::delete('/kb/{idIntent}', [$c, 'kbDestroy'])->whereNumber('idIntent')->name('kb.destroy');
            Route::get('/export/{jenis}', [$c, 'export'])->where('jenis', 'latih|ood')->name('export');
        });

        // ── Latih Model: latih ulang model chatbot dari data terbaru (diproses antrean). 404 bila chatbot.panel_latih = false ──
        Route::middleware(\App\Http\Middleware\PanelLatihAktif::class)->group(function () {
            Route::get('/latih-model', [\App\Http\Controllers\ADM\ChatbotModelController::class, 'index'])->name('latih-model.index');
            Route::post('/latih-model', [\App\Http\Controllers\ADM\ChatbotModelController::class, 'store'])
                ->middleware('throttle:4,1')->name('latih-model.store');
            Route::get('/latih-model/status/{run}', [\App\Http\Controllers\ADM\ChatbotModelController::class, 'status'])
                ->whereNumber('run')->name('latih-model.status');
            Route::post('/latih-model/uji', [\App\Http\Controllers\ADM\ChatbotModelController::class, 'uji'])
                ->middleware('throttle:20,1')->name('latih-model.uji');
            Route::post('/latih-model/aktifkan/{run}', [\App\Http\Controllers\ADM\ChatbotModelController::class, 'aktifkan'])
                ->whereNumber('run')->name('latih-model.aktifkan');
            Route::post('/latih-model/rekonsiliasi/{run}', [\App\Http\Controllers\ADM\ChatbotModelController::class, 'rekonsiliasi'])
                ->whereNumber('run')->name('latih-model.rekonsiliasi');
            Route::post('/latih-model/pulihkan', [\App\Http\Controllers\ADM\ChatbotModelController::class, 'pulihkan'])
                ->name('latih-model.pulihkan');
            Route::post('/latih-model/snapshot', [\App\Http\Controllers\ADM\ChatbotModelController::class, 'snapshotBuat'])
                ->name('latih-model.snapshot');
            Route::post('/latih-model/snapshot/{snapshot}/pulihkan', [\App\Http\Controllers\ADM\ChatbotModelController::class, 'snapshotPulihkan'])
                ->whereNumber('snapshot')->name('latih-model.snapshot-pulihkan');
        });
    });

    // 1B. ADMIN MANAJEMEN ROUTES (role: admin_mnj — sesuai Use Case Diagram: Dashboard Admin, Melihat Laporan, Kelola Data Pengguna, Audit Log & Verifikasi Hash Chain)
    Route::middleware(['role:admin_mnj'])->prefix('admin-mnj')->name('admin-mnj.')->group(function () {
        Route::get('/', fn () => redirect()->route('admin-mnj.dashboard'));
        Route::get('/dashboard', [AdminManajemenController::class, 'dashboard'])->name('dashboard');

        // Laporan Kebun MNJ (sesuai Use Case Diagram: Admin Melihat Laporan)
        Route::get('/laporan', [AdminManajemenController::class, 'laporan'])->name('laporan');
        Route::get('/laporan/export', [AdminManajemenController::class, 'laporanExport'])->name('laporan.export');

        // Kelola Data Pengguna MNJ (Tambah, Ubah, Hapus — hanya role pekebun & admin_mnj)
        Route::prefix('pengguna')->name('pengguna.')->group(function () {
            Route::get('/', [AdminManajemenController::class, 'indexPengguna'])->name('index');
            Route::get('/create', [AdminManajemenController::class, 'createPengguna'])->name('create');
            Route::post('/', [AdminManajemenController::class, 'storePengguna'])->name('store');
            Route::get('/{user}/edit', [AdminManajemenController::class, 'editPengguna'])->whereNumber('user')->name('edit');
            Route::put('/{user}', [AdminManajemenController::class, 'updatePengguna'])->whereNumber('user')->name('update');
            Route::delete('/{user}', [AdminManajemenController::class, 'destroyPengguna'])->whereNumber('user')->name('destroy');
        });

        // Audit Log Hash Chain (Tabel audit_logs untuk Modul MNJ)
        Route::get('/audit-log', [AdminAuditLogHashController::class, 'index'])->name('audit-log.index');
        Route::post('/audit-log/verify', [AdminAuditLogHashController::class, 'verify'])->name('audit-log.verify');
        Route::get('/audit-log/export', [AdminAuditLogHashController::class, 'export'])->name('audit-log.export');
        Route::get('/audit-log/{auditLog}', [AdminAuditLogHashController::class, 'show'])->name('audit-log.show');
    });

    // 2. PETANI MARKETPLACE WEB ROUTES (diarahkan ke Informasi Download Aplikasi Mobile)
    Route::middleware(['role:pekebun'])->prefix('petani')->name('petani.')->group(function () {
        $toMobileFarmer = fn() => redirect()->route('mobile.app', ['context' => 'petani']);
        Route::get('/dashboard', $toMobileFarmer)->name('dashboard');
        Route::get('/produk', $toMobileFarmer)->name('produk.index');
        Route::get('/produk/create', $toMobileFarmer)->name('produk.create');
        Route::post('/produk', $toMobileFarmer)->name('produk.store');
        Route::get('/produk/{id}', $toMobileFarmer)->name('produk.show');
        Route::get('/produk/{id}/edit', $toMobileFarmer)->name('produk.edit');
        Route::match(['put', 'patch'], '/produk/{id}', $toMobileFarmer)->name('produk.update');
        Route::delete('/produk/{id}', $toMobileFarmer)->name('produk.destroy');
        Route::get('/pesanan', $toMobileFarmer)->name('pesanan.index');
        Route::get('/pesanan/{id}', $toMobileFarmer)->name('pesanan.show');
        Route::match(['put', 'patch'], '/pesanan/{id}', $toMobileFarmer)->name('pesanan.update');
        Route::post('/pesanan/{id}/timbangan', $toMobileFarmer)->name('pesanan.timbangan');
        Route::get('/midtrans', $toMobileFarmer)->name('midtrans.index');
        Route::post('/midtrans', $toMobileFarmer)->name('midtrans.update');
        Route::get('/scan', $toMobileFarmer)->name('scan.index');
        Route::post('/scan/verify', $toMobileFarmer)->name('scan.verify');
        Route::get('/dompet', $toMobileFarmer)->name('dompet.index');
        Route::get('/iot', fn() => redirect()->route('layanan.index'))->name('iot.index');
    });

    // 3. KONSUMEN WEB ROUTES (pesanan & pembelian diarahkan ke Aplikasi Mobile)
    Route::middleware(['role:user'])->prefix('konsumen')->name('konsumen.')->group(function () {
        $toMobileKonsumen = fn() => redirect()->route('mobile.app');
        Route::get('/pesanan', $toMobileKonsumen)->name('pesanan.index');
        Route::get('/pesanan/{id}', $toMobileKonsumen)->name('pesanan.show');
        Route::delete('/pesanan/{id}', $toMobileKonsumen)->name('pesanan.destroy');
        Route::put('/pesanan/{id}/cancel', $toMobileKonsumen)->name('pesanan.cancel');
        Route::patch('/pesanan/{id}/selesai', $toMobileKonsumen)->name('pesanan.selesai');
        Route::post('/pesanan/{id}/bayar-pelunasan', $toMobileKonsumen)->name('pesanan.bayar-pelunasan');
        Route::post('/pesanan/{id}/refresh-snap-token', $toMobileKonsumen)->name('pesanan.refresh-snap-token');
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

        // ── Asisten Virtual (widget chatbot): endpoint proxy ke layanan Flask ──
        Route::post('/asisten/pesan', [\App\Http\Controllers\Portal\AsistenController::class, 'pesan'])
            ->middleware('throttle:20,1,asisten-pesan')->name('asisten.pesan');
        Route::get('/asisten/riwayat', [\App\Http\Controllers\Portal\AsistenController::class, 'riwayat'])
            ->middleware('throttle:60,1,asisten-riwayat')->name('asisten.riwayat');
        Route::get('/asisten/riwayat/{percakapan}', [\App\Http\Controllers\Portal\AsistenController::class, 'riwayatDetail'])
            ->where('percakapan', '[0-9]{1,18}')->middleware('throttle:60,1,asisten-detail')->name('asisten.riwayat.detail');
        Route::delete('/asisten/riwayat/{percakapan}', [\App\Http\Controllers\Portal\AsistenController::class, 'hapusRiwayat'])
            ->where('percakapan', '[0-9]{1,18}')->middleware('throttle:30,1,asisten-hapus')->name('asisten.riwayat.hapus');
        Route::delete('/asisten/riwayat', [\App\Http\Controllers\Portal\AsistenController::class, 'hapusSemuaRiwayat'])
            ->middleware('throttle:10,1,asisten-hapus-semua')->name('asisten.riwayat.hapus-semua');
        Route::post('/asisten/percakapan-baru', [\App\Http\Controllers\Portal\AsistenController::class, 'percakapanBaru'])
            ->middleware('throttle:20,1,asisten-baru')->name('asisten.baru');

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

            // Informasi Cuaca
            Route::get('/cuaca', [ManajemenController::class, 'cuacaIndex'])->name('cuaca.index');
            Route::get('/cuaca/create', [ManajemenController::class, 'cuacaCreate'])->name('cuaca.create');
            Route::post('/cuaca', [ManajemenController::class, 'cuacaStore'])->name('cuaca.store');
            Route::post('/cuaca/sync', [ManajemenController::class, 'cuacaSync'])->name('cuaca.sync');
            Route::get('/cuaca/{cuaca}/edit', [ManajemenController::class, 'cuacaEdit'])->name('cuaca.edit');
            Route::put('/cuaca/{cuaca}', [ManajemenController::class, 'cuacaUpdate'])->name('cuaca.update');
            Route::delete('/cuaca/{cuaca}', [ManajemenController::class, 'cuacaDestroy'])->name('cuaca.destroy');
        });

        // ── Portal Marketplace (dialihkan ke Informasi Aplikasi Mobile) ──
        Route::prefix('marketplace')->name('marketplace.')->group(function () {
            Route::get('/', fn() => redirect()->route('mobile.app', ['context' => 'petani']))->name('dashboard');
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