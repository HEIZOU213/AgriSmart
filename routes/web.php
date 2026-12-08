<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Http\Request;

// --- Impor Tambahan untuk Socialite ---
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
// -------------------------------------

// --- Impor Controller ---
use App\Http\Controllers\CustomAuthController;
use App\Http\Controllers\AuthOtpController; // <--- IMPOR CONTROLLER OTP (BARU)
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\EdukasiController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\MarketChatController;
use App\Http\Controllers\KontakController;

// --- IMPOR IOT CONTROLLER (BARU) ---
use App\Http\Controllers\IotController;

// --- [PERBAIKAN 1] IMPOR MIDDLEWARE ACTIVITY ---
use App\Http\Middleware\UserActivity;

// Admin
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\KontenEdukasiController as AdminKontenEdukasi;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminController;

// Petani
use App\Http\Controllers\Petani\DashboardController as PetaniDashboard;
use App\Http\Controllers\Petani\ProdukController as PetaniProduk;
use App\Http\Controllers\Petani\PesananController as PetaniPesananController;
use App\Http\Controllers\Petani\MidtransController as PetaniMidtransController;
use App\Http\Controllers\Petani\ScanController as PetaniScanController;

// Konsumen
use App\Http\Controllers\Konsumen\PesananController as KonsumenPesanan;

// Portal
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Portal\PembibitanController;
use App\Http\Controllers\Portal\PertumbuhanController;
use App\Http\Controllers\Portal\ManajemenController;
use App\Http\Controllers\Portal\MarketplacePortalController;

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

// Pembelian & Katalog Produk Web diarahkan ke Informasi Download Aplikasi Mobile
Route::get('/produk', fn() => redirect()->route('mobile.app'))->name('produk.index');
Route::get('/produk/{id}', fn() => redirect()->route('mobile.app'))->whereNumber('id')->name('produk.show');

// --- LAYANAN SMART GARDEN IOT (FRONTEND BARU) ---
Route::get('/layanan/smart-garden', [IotController::class, 'serviceIndex'])->name('layanan.index');
Route::get('/layanan/smart-garden/{serial_number}', [IotController::class, 'serviceShow'])->name('layanan.show');

// Form Kontak
Route::get('/kontak', [KontakController::class, 'show'])->name('kontak.show');
Route::post('/kontak', [KontakController::class, 'store'])->name('kontak.store');

// --- AUTHENTICATION (GOOGLE SOCIALITE - WEB & MOBILE HYBRID) ---
Route::get('/auth/google/redirect', function (Request $request) {
    $isMobile = $request->query('mobile') == '1' || $request->has('mobile');

    if ($isMobile) {
        if (Auth::check()) {
            Auth::logout();
        }
        session(['is_mobile_app' => true]);
        session()->save();
        Cookie::queue(Cookie::make('is_mobile_app', '1', 15, '/', null, false, false));

        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    if (Auth::check()) {
        return redirect('/dashboard');
    }

    return Socialite::driver('google')->redirect();
})->name('socialite.google.redirect');

Route::get('/auth/callback', function (Request $request) {
    $isMobile = session('is_mobile_app') || $request->cookie('is_mobile_app') == '1' || $request->query('mobile') == '1';

    if ($request->has('error')) {
        if ($isMobile) {
            return redirect(url('/auth/google/mobile-failed?error=' . urlencode('Login Google dibatalkan oleh pengguna.')));
        }
        return redirect('/login')->withErrors(['socialite' => 'Otentikasi Google dibatalkan. Silakan coba lagi.']);
    }

    try {
        try {
            $socialiteUser = Socialite::driver('google')->user();
        } catch (\Laravel\Socialite\Two\InvalidStateException $stateEx) {
            if ($isMobile) {
                $socialiteUser = Socialite::driver('google')->stateless()->user();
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

        $token = $user->createToken('auth_token')->plainTextToken;
        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'foto_profil' => $user->foto_profil,
            'no_telepon' => $user->no_telepon,
            'alamat' => $user->alamat,
        ];

        $query = http_build_query([
            'token' => $token,
            'user' => json_encode($userData),
        ]);

        return redirect(url('/auth/google/mobile-success?' . $query));
    }

    Auth::login($user, true);
    return redirect('/dashboard');
})->name('socialite.google.callback');

Route::get('/auth/google/mobile-success', function () {
    return response('<!DOCTYPE html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login Berhasil</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#F8FAFC;text-align:center}.card{background:#fff;padding:32px 24px;border-radius:20px;box-shadow:0 4px 15px rgba(0,0,0,0.06);max-width:320px;width:90%}.icon{width:56px;height:56px;background:#DCFCE7;color:#15803D;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 16px;font-weight:bold}h3{color:#0F172A;margin:0 0 8px}p{color:#64748B;font-size:13px;margin:0}</style></head><body><div class="card"><div class="icon">&#10003;</div><h3>Login Google Berhasil</h3><p>Sedang menghubungkan ke aplikasi AgriSmart...</p></div></body></html>', 200, ['Content-Type' => 'text/html']);
})->name('socialite.google.mobile.success');

Route::get('/auth/google/mobile-failed', function (Request $request) {
    $error = htmlspecialchars($request->query('error', 'Login Google dibatalkan atau gagal.'));
    return response('<!DOCTYPE html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login Gagal</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#F8FAFC;text-align:center}.card{background:#fff;padding:32px 24px;border-radius:20px;box-shadow:0 4px 15px rgba(0,0,0,0.06);max-width:320px;width:90%}.icon{width:56px;height:56px;background:#FEE2E2;color:#DC2626;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 16px;font-weight:bold}h3{color:#0F172A;margin:0 0 8px}p{color:#64748B;font-size:13px;margin:0}</style></head><body><div class="card"><div class="icon">&#10005;</div><h3>Login Google Gagal</h3><p>' . $error . '</p></div></body></html>', 200, ['Content-Type' => 'text/html']);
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
    Route::get('/forgot-password', [\App\Http\Controllers\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\ForgotPasswordController::class, 'sendResetOtp'])->name('password.email')->middleware('throttle:auth');
    Route::get('/reset-password-verify', [\App\Http\Controllers\ForgotPasswordController::class, 'showVerifyForm'])->name('password.verify');
    Route::post('/reset-password-verify', [\App\Http\Controllers\ForgotPasswordController::class, 'verifyOtp'])->name('password.verify.submit')->middleware('throttle:auth');
    Route::get('/reset-password', [\App\Http\Controllers\ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\ForgotPasswordController::class, 'resetPassword'])->name('password.reset.update');
    // ---------------------------------------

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

    // Token API generator untuk sesi web (Mobile WebView Bridge)
    Route::get('/auth/current-user-token', function (Request $request) {
        $user = Auth::user();
        if ($user->role === 'admin') {
            return response()->json(['success' => false, 'message' => 'Akun Admin dilarang masuk melalui aplikasi mobile.'], 403);
        }
        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'foto_profil' => $user->foto_profil,
                'no_telepon' => $user->no_telepon,
                'alamat' => $user->alamat,
            ]
        ]);
    })->name('auth.current.token');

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

        // ── Chatbot: kelola intent, dataset pertanyaan, knowledge base ──
        Route::prefix('chatbot')->name('chatbot.')->group(function () {
            $c = \App\Http\Controllers\Admin\ChatbotController::class;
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

        // ── Latih Model: latih ulang model chatbot dari data terbaru (diproses antrean) ──
        Route::get('/latih-model', [\App\Http\Controllers\Admin\ChatbotModelController::class, 'index'])->name('latih-model.index');
        Route::post('/latih-model', [\App\Http\Controllers\Admin\ChatbotModelController::class, 'store'])
            ->middleware('throttle:4,1')->name('latih-model.store');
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

        // ── Portal Pembibitan ─────────────────────────────────
        Route::prefix('pembibitan')->name('pembibitan.')->group(function () {
            Route::get('/', [PembibitanController::class, 'dashboard'])->name('dashboard');

            // Data Bibit
            Route::get('/bibit', [PembibitanController::class, 'bibitIndex'])->name('bibit.index');
            Route::get('/bibit/create', [PembibitanController::class, 'bibitCreate'])->name('bibit.create');
            Route::post('/bibit', [PembibitanController::class, 'bibitStore'])->name('bibit.store');
            Route::get('/bibit/{bibit}/edit', [PembibitanController::class, 'bibitEdit'])->name('bibit.edit');
            Route::put('/bibit/{bibit}', [PembibitanController::class, 'bibitUpdate'])->name('bibit.update');
            Route::delete('/bibit/{bibit}', [PembibitanController::class, 'bibitDestroy'])->name('bibit.destroy');
            Route::get('/bibit/{bibit}/tanam', [PembibitanController::class, 'tanamCreate'])->name('bibit.tanam.create');
            Route::post('/bibit/{bibit}/tanam', [PembibitanController::class, 'tanamStore'])->name('bibit.tanam.store');

            // Pengadaan
            Route::get('/pengadaan', [PembibitanController::class, 'pengadaanIndex'])->name('pengadaan.index');
            Route::get('/pengadaan/create', [PembibitanController::class, 'pengadaanCreate'])->name('pengadaan.create');
            Route::post('/pengadaan', [PembibitanController::class, 'pengadaanStore'])->name('pengadaan.store');
            Route::get('/pengadaan/{pengadaan}/edit', [PembibitanController::class, 'pengadaanEdit'])->name('pengadaan.edit');
            Route::put('/pengadaan/{pengadaan}', [PembibitanController::class, 'pengadaanUpdate'])->name('pengadaan.update');
            Route::delete('/pengadaan/{pengadaan}', [PembibitanController::class, 'pengadaanDestroy'])->name('pengadaan.destroy');

            // Monitoring
            Route::get('/monitoring', [PembibitanController::class, 'monitoringIndex'])->name('monitoring.index');
            Route::get('/monitoring/create', [PembibitanController::class, 'monitoringCreate'])->name('monitoring.create');
            Route::post('/monitoring', [PembibitanController::class, 'monitoringStore'])->name('monitoring.store');
            Route::get('/monitoring/{monitoring}/edit', [PembibitanController::class, 'monitoringEdit'])->name('monitoring.edit');
            Route::put('/monitoring/{monitoring}', [PembibitanController::class, 'monitoringUpdate'])->name('monitoring.update');
            Route::delete('/monitoring/{monitoring}', [PembibitanController::class, 'monitoringDestroy'])->name('monitoring.destroy');

            // Jadwal
            Route::get('/jadwal', [PembibitanController::class, 'jadwalIndex'])->name('jadwal.index');
            Route::get('/jadwal/create', [PembibitanController::class, 'jadwalCreate'])->name('jadwal.create');
            Route::post('/jadwal', [PembibitanController::class, 'jadwalStore'])->name('jadwal.store');
            Route::get('/jadwal/{jadwal}/edit', [PembibitanController::class, 'jadwalEdit'])->name('jadwal.edit');
            Route::put('/jadwal/{jadwal}', [PembibitanController::class, 'jadwalUpdate'])->name('jadwal.update');
            Route::delete('/jadwal/{jadwal}', [PembibitanController::class, 'jadwalDestroy'])->name('jadwal.destroy');
            Route::patch('/jadwal/{jadwal}/selesai', [PembibitanController::class, 'jadwalSelesai'])->name('jadwal.selesai');

            // Laporan
            Route::get('/laporan', [PembibitanController::class, 'laporan'])->name('laporan');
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
| tetap muncul sempurna di cPanel hosting agrismart.biz.id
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