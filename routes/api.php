<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// --- 1. IMPOR CONTROLLER ---

// Controller Khusus API
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PetaniDashboardController; 
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\KeranjangController;
use App\Http\Controllers\Api\MarketplaceEnhancementController;
use App\Http\Controllers\Api\ChatbotDataController;

// Controller Umum & MKP
use App\Http\Controllers\MKP\MkpProdukPublikController as ProdukController;
use App\Http\Controllers\PUB\PubEdukasiController as EdukasiController;
use App\Http\Controllers\MKP\MkpCartController as CartController;
use App\Http\Controllers\MKP\MkpCheckoutController as CheckoutController;
use App\Http\Controllers\MKP\MkpOrderChatController as ChatController;       // Chat Umum
use App\Http\Controllers\MKP\MkpChatController as MarketChatController; // Chat Jual Beli
use App\Http\Controllers\PUB\PubKontakController as KontakController;     // Untuk Kontak Kami

// Controller Khusus Role (Petani/Konsumen)
use App\Http\Controllers\MKP\MkpProdukPetaniController as PetaniProdukController;
use App\Http\Controllers\MKP\MkpPesananPetaniController as PetaniPesananController;
use App\Http\Controllers\MKP\MkpPesananKonsumenController as KonsumenPesananController;

// --- IMPORT CONTROLLER IOT ---
use App\Http\Controllers\IOT\IotController;

// --- IMPORT MIDDLEWARE ---
use App\Http\Middleware\UserActivity; // <--- TAMBAHKAN INI

/*
|--------------------------------------------------------------------------
| API ROUTES AGRI SMART (FULL IOT & WEB SYNC VERSION)
|--------------------------------------------------------------------------
*/

// ====================================================
// 1. PUBLIC ROUTES (TIDAK BUTUH LOGIN)
// ====================================================

Route::post('/login/google', [App\Http\Controllers\Api\AuthController::class, 'loginByGoogle'])->middleware('throttle:auth');
Route::post('/auth/google/exchange-code', [App\Http\Controllers\Api\AuthController::class, 'exchangeGoogleMobileCode'])->middleware('throttle:10,1');

// Payment Gateway Callback (Midtrans)
Route::post('midtrans-callback', [CheckoutController::class, 'callback']);

// Auth (Register dengan OTP & Login)
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/register/verify-otp', [AuthController::class, 'verifyRegisterOtp'])->middleware('throttle:10,1');
Route::post('/register/resend-otp', [AuthController::class, 'resendRegisterOtp'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');

// --- RUTE IOT UNTUK ESP32 (AUTENTIKASI SECRET PERANGKAT) ---
Route::post('/iot/receive', [IotController::class, 'receiveData'])->middleware('throttle:60,1');
Route::post('/iot/receive-data', [IotController::class, 'receiveData'])->middleware('throttle:60,1');

// Halaman Depan (Public Data)
Route::get('/kategori', [ProdukController::class, 'apiCategories']); // List Kategori Produk
Route::get('/produk', [ProdukController::class, 'apiIndex']);       // List Produk
Route::get('/produk/{id}', [ProdukController::class, 'apiShow']);   // Detail Produk
Route::get('/produk/{id}/reviews', [MarketplaceEnhancementController::class, 'getProductReviews']); // Ulasan Produk
Route::get('/edukasi', [EdukasiController::class, 'apiIndex']);     // List Edukasi
Route::get('/edukasi/{slug}', [EdukasiController::class, 'apiShow']); // Detail Edukasi

// Kontak Kami
Route::post('/kontak', [KontakController::class, 'apiStore'])->middleware('throttle:5,1'); // Kirim Pesan Kontak

// Realtime Notifikasi (Bisa diakses Guest / Terautentikasi Sanctum atau Web)
Route::get('/cek-notifikasi', [ChatController::class, 'checkNotifications']);


// ====================================================
// 2. PROTECTED ROUTES (WAJIB LOGIN / BERTOKEN)
// ====================================================
Route::middleware('auth:sanctum')->group(function () {

    // --- USER INFO & LOGOUT ---
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user() 
        ]);
    });
    
    Route::post('/logout', [AuthController::class, 'logout']);

    // --- PROFILE ---
    Route::get('/profile/me', [AuthController::class, 'getProfile']);
    Route::post('/profile/update', [AuthController::class, 'updateProfile']); 
    Route::post('/profile/password', [AuthController::class, 'updatePassword']);
    Route::delete('/profile/delete-account', [AuthController::class, 'deleteAccount']);

    // --- KERANJANG (CART) ---
    Route::get('/cart', [CartController::class, 'apiIndex']); 
    Route::post('/cart/add', [CartController::class, 'apiStore']); 
    Route::patch('/cart/update/{id}', [CartController::class, 'apiUpdate']);
    Route::delete('/cart/remove/{id}', [CartController::class, 'apiDestroy']);

    // --- CHECKOUT & ORDER HISTORY ---
    Route::get('/checkout/seller-payment/{id}', [ProdukController::class, 'apiPaymentInfo']); // Info Rekening/DANA Penjual untuk Checkout
    Route::post('/checkout', [CheckoutController::class, 'apiProcess']); // Proses Pesanan
    Route::get('/orders', [KonsumenPesananController::class, 'apiIndex']); // List Semua Order User
    Route::get('/orders/{id}', [KonsumenPesananController::class, 'apiShow']); // Detail Order
    Route::get('/konsumen/pesanan', [KonsumenPesananController::class, 'apiIndex']); // Alias endpoint konsumen pesanan
    Route::get('/konsumen/pesanan/{id}', [KonsumenPesananController::class, 'apiShow']); // Alias endpoint konsumen pesanan detail
    Route::post('/orders/{id}/cancel', [KonsumenPesananController::class, 'apiCancel']); // Batalkan Order
    Route::post('/orders/{id}/selesai', [KonsumenPesananController::class, 'apiSelesai']); // Konfirmasi Selesai Order
    Route::delete('/orders/{id}/archive', [KonsumenPesananController::class, 'apiArchive']); // Arsipkan Order
    Route::post('/orders/{id}/archive', [KonsumenPesananController::class, 'apiArchive']); // Alias Arsipkan Order
    Route::post('/orders/{id}/upload-proof', [MarketplaceEnhancementController::class, 'uploadBuktiPembayaran']); // Upload Bukti Transfer
    Route::post('/reviews', [MarketplaceEnhancementController::class, 'storeReview']); // Simpan Rating & Ulasan

    // --- CHAT SYSTEM (MARKET & UMUM) ---
    // Chat Umum & Market Chat
    Route::get('/chat', [MarketChatController::class, 'getChatList']); 
    Route::get('/chat/{receiver_id}', [MarketChatController::class, 'getMessages']); 
    Route::post('/chat/send', [MarketChatController::class, 'sendMessage']); 
    
    // Market Chat (Sesuai Web - INI PENTING UNTUK MOBILE APP)
    // Mobile App akan akses endpoint ini untuk update Last Seen & Chat
    Route::get('/market-chat/list', [MarketChatController::class, 'getChatList']);
    Route::get('/market-chat/{receiver_id}', [MarketChatController::class, 'getMessages']);
    Route::post('/market-chat/send', [MarketChatController::class, 'sendMessage']);

    // --- NOTIFIKASI & COUNTING ---
    Route::get('/notifikasi', [NotifikasiController::class, 'index']);
    Route::get('/keranjang/count', [KeranjangController::class, 'count']);
    Route::get('/notifikasi/count', [NotifikasiController::class, 'countUnread']);
    Route::post('/pesanan/mark-seen', [ChatController::class, 'markOrdersSeen']);

    // --- DATA UNTUK CHATBOT (READ-ONLY) ---
    Route::prefix('chatbot')->middleware('throttle:chatbot')->group(function () {

        // Data milik pekebun (dibatasi per user_id di controller)
        Route::middleware('role:pekebun')->group(function () {
            Route::get('/bibit',         [ChatbotDataController::class, 'bibit']);
            Route::get('/pertumbuhan',   [ChatbotDataController::class, 'pertumbuhan']);
            Route::get('/jadwal',        [ChatbotDataController::class, 'jadwal']);
            Route::get('/operasional',   [ChatbotDataController::class, 'operasional']);
            Route::get('/hama-penyakit', [ChatbotDataController::class, 'hamaPenyakit']); // stub sampai modul siap
            Route::get('/knowledge/{intent}', [ChatbotDataController::class, 'knowledge'])->where('intent', '[a-z_]{1,50}');
            Route::get('/mapping',       [ChatbotDataController::class, 'mapping']);
        });

        // Marketplace: pekebun dan konsumen boleh
        Route::get('/produk', [ChatbotDataController::class, 'produk'])->middleware('role:pekebun,user');
    });

    // ====================================================
    // 3. ROLE: PETANI ROUTES
    // ====================================================
    Route::middleware('role:pekebun')->group(function () {
        
        // Dashboard Petani
        Route::get('/petani/dashboard', [PetaniDashboardController::class, 'index']);
        
        // Manajemen Produk Petani
        Route::get('/petani/produk', [PetaniProdukController::class, 'apiIndex']);
        Route::get('/petani/stock-histories', [PetaniProdukController::class, 'apiStockHistories']);
        Route::post('/petani/produk/store', [PetaniProdukController::class, 'apiStore']);
        Route::post('/petani/produk/{id}/adjust-stock', [PetaniProdukController::class, 'apiAdjustStock']);
        Route::post('/petani/produk/{id}', [PetaniProdukController::class, 'apiUpdate']); 
        Route::delete('/petani/produk/{id}', [PetaniProdukController::class, 'apiDestroy']);
        
        // Pesanan Masuk
        Route::get('/petani/pesanan', [PetaniPesananController::class, 'apiIndex']);
        Route::post('/petani/pesanan/{id}/update-status', [PetaniPesananController::class, 'apiUpdateStatus']);
        Route::post('/petani/pesanan/verify-qr', [PetaniPesananController::class, 'apiVerifyQr']);
        Route::post('/petani/pesanan/scan/verify', [PetaniPesananController::class, 'apiVerifyQr']); // Alias untuk scanner mobile
        Route::post('/petani/pesanan/{id}/settle', [PetaniPesananController::class, 'apiSettleOrder']);
        Route::post('/petani/pesanan/scan/settle/{id}', [PetaniPesananController::class, 'apiSettleOrder']); // Alias untuk scanner mobile
        Route::post('/petani/pesanan/{id}/timbangan', [PetaniPesananController::class, 'inputTimbangan']); // Endpoint API timbangan panen

        // --- MANAJEMEN ALAT IOT (PETANI) ---
        Route::get('/petani/iot', [IotController::class, 'index']);        // List semua alat
        Route::post('/petani/iot/claim', [IotController::class, 'claimDevice']); // Klaim alat baru
        Route::post('/petani/iot/toggle/{id}', [IotController::class, 'togglePump']); // On/Off Pompa
        Route::post('/petani/iot/auto/{id}', [IotController::class, 'setAuto']); // Set ke Auto
        Route::get('/iot/data/{serial_number}', [IotController::class, 'getLatestData']);
    });

    // ====================================================
    // 4. ROLE: KONSUMEN ROUTES
    // ====================================================
    Route::middleware('role:user')->group(function () {
        
        // Route Cancel Order untuk Flutter
        Route::post('/orders/{id}/cancel', [KonsumenPesananController::class, 'apiCancel']);

        // Backup Route
        Route::post('/pesanan/{id}/cancel', [KonsumenPesananController::class, 'apiCancel']);
    });

});