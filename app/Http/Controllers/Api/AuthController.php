<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; // Wajib import Auth
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator; // Wajib import Validator
use Illuminate\Validation\Rule; // <--- Tambahkan ini
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use App\Mail\OtpLoginMail;
use App\Models\User; // Wajib import Model User
use App\Services\AuditTrailService;
use App\Services\GoogleIdTokenVerifier;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // 1. Validasi Input
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Input tidak valid',
                'errors' => $validator->errors()
            ], 422);
        }

        // 2. Cek Kredensial (Email & Password)
        if (!Auth::attempt($request->only('email', 'password'))) {
            AuditTrailService::logFailedLogin((string) $request->email, User::where('email', $request->email)->first(), 'Login API mobile gagal', $request);
            return response()->json([
                'success' => false,
                'message' => 'Email atau Password salah'
            ], 401);
        }

        // 3. Jika Berhasil, Buat Token
        try {
            $user = User::where('email', $request->email)->firstOrFail();

            if ($user->adalahAkunUjiChatbot()) {
                Auth::logout();
                AuditTrailService::logFailedLogin((string) $request->email, $user, 'Akun khusus pengujian chatbot ditolak login manusia', $request);
                return response()->json([
                    'success' => false,
                    'message' => 'Email atau Password salah'
                ], 401);
            }

            if ($user->role === 'admin') {
                AuditTrailService::logFailedLogin((string) $request->email, $user, 'Admin ditolak mengakses API publik', $request);
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Admin dilarang mengakses API publik.',
                ], 403);
            }
            
            // INI YANG SERING BIKIN ERROR 500 KALAU MODEL USER BELUM DIEDIT
            $token = $user->createToken('auth_token')->plainTextToken;
            AuditTrailService::logLogin($user, 'mobile_api', $request);

            return response()->json([
                'success' => true,
                'message' => 'Login Berhasil',
                'data' => [
                    'user' => $user,
                    'token' => $token
                ]
            ], 200);

        } catch (\Exception $e) {
            // Ini akan memberitahu kita apa error aslinya jika 500 lagi
            return response()->json([
                'success' => false,
                'message' => 'Error Server: ' . $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        AuditTrailService::logLogout($request->user(), $request);
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil']);
    }

    private function registerOtpCacheKey(string $email): string
    {
        return 'pending_register:' . hash('sha256', strtolower(trim($email)));
    }

    private function dispatchRegisterOtpEmail(string $email, string $otp): ?string
    {
        $mailer = (string) config('mail.default', 'log');
        if (!app()->environment(['local', 'testing']) && in_array($mailer, ['log', 'array'], true)) {
            \Log::error("OTP registrasi gagal: MAIL_MAILER masih '{$mailer}' pada environment non-lokal.");
            return "Layanan email server belum aktif (MAIL_MAILER masih '{$mailer}'). Silakan atur SMTP di .env hosting.";
        }

        try {
            Mail::to($email)->send(new OtpLoginMail($otp));
            return null;
        } catch (\Throwable $e) {
            \Log::error('Gagal mengirim email OTP registrasi: ' . $e->getMessage());
            return 'Gagal mengirim kode OTP ke email. Pastikan konfigurasi SMTP server & alamat email aktif.';
        }
    }

    // --- REGISTER KONSUMEN MANUAL DENGAN VERIFIKASI OTP EMAIL ---
    public function register(Request $request)
    {
        $normalizedEmail = strtolower(trim((string) $request->email));
        $request->merge(['email' => $normalizedEmail]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email:rfc|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'no_telepon' => 'nullable|string|max:20',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $mailError = $this->dispatchRegisterOtpEmail($normalizedEmail, $otp);
        if ($mailError !== null) {
            return response()->json([
                'success' => false,
                'message' => $mailError,
            ], 500);
        }

        $nowTs = now()->timestamp;
        $cacheKey = $this->registerOtpCacheKey($normalizedEmail);
        Cache::put($cacheKey, [
            'name' => trim((string) $request->name),
            'email' => $normalizedEmail,
            'password_hash' => Hash::make((string) $request->password),
            'no_telepon' => $request->no_telepon ? trim((string) $request->no_telepon) : null,
            'otp_hash' => Hash::make($otp),
            'expires_at' => $nowTs + 300, // 5 menit, selaras dengan web
            'last_sent_at' => $nowTs,
            'attempts' => 0,
        ], now()->addMinutes(15));

        return response()->json([
            'success' => true,
            'requires_otp' => true,
            'message' => 'Kode OTP 6 digit telah dikirim ke email Anda. Silakan verifikasi untuk mengaktifkan akun.',
            'data' => [
                'email' => $normalizedEmail,
                'expires_in_seconds' => 300,
            ],
        ], 200);
    }

    // --- VERIFIKASI OTP REGISTRASI KONSUMEN ---
    public function verifyRegisterOtp(Request $request)
    {
        $normalizedEmail = strtolower(trim((string) $request->email));
        $request->merge(['email' => $normalizedEmail]);

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $cacheKey = $this->registerOtpCacheKey($normalizedEmail);
        $pending = Cache::get($cacheKey);
        if (!is_array($pending)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi verifikasi pendaftaran tidak ditemukan atau sudah kedaluwarsa. Silakan daftar ulang.',
            ], 410);
        }

        if (now()->timestamp > (int) ($pending['expires_at'] ?? 0)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP sudah kedaluwarsa. Silakan klik Kirim Ulang OTP.',
            ], 422);
        }

        if (empty($pending['otp_hash'])) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP sebelumnya telah diblokir karena salah berulang kali. Silakan kirim ulang kode OTP baru.',
            ], 429);
        }

        if (!Hash::check((string) $request->otp, $pending['otp_hash'])) {
            $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;
            if ($pending['attempts'] >= 5) {
                $pending['otp_hash'] = null;
                Cache::put($cacheKey, $pending, now()->addMinutes(10));
                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak percobaan OTP salah. Silakan kirim ulang kode OTP baru.',
                ], 429);
            }

            Cache::put($cacheKey, $pending, now()->addMinutes(15));
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP salah. Silakan periksa kembali kode pada email Anda.',
            ], 422);
        }

        if (User::where('email', $normalizedEmail)->exists()) {
            Cache::forget($cacheKey);
            return response()->json([
                'success' => false,
                'message' => 'Email ini sudah terdaftar. Silakan masuk dengan akun Anda.',
            ], 409);
        }

        $user = DB::transaction(function () use ($pending) {
            $newUser = User::create([
                'name' => $pending['name'],
                'email' => $pending['email'],
                'password' => $pending['password_hash'],
                'no_telepon' => $pending['no_telepon'],
                'role' => 'user',
            ]);
            $newUser->email_verified_at = now();
            $newUser->save();
            return $newUser;
        });

        Cache::forget($cacheKey);
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Verifikasi berhasil! Akun konsumen Anda telah aktif.',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ], 201);
    }

    // --- KIRIM ULANG OTP REGISTRASI KONSUMEN ---
    public function resendRegisterOtp(Request $request)
    {
        $normalizedEmail = strtolower(trim((string) $request->email));
        $request->merge(['email' => $normalizedEmail]);

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Format email tidak valid.',
            ], 422);
        }

        $cacheKey = $this->registerOtpCacheKey($normalizedEmail);
        $pending = Cache::get($cacheKey);
        if (!is_array($pending)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pendaftaran tidak ditemukan atau sudah kedaluwarsa. Silakan daftar ulang.',
            ], 410);
        }

        $nowTs = now()->timestamp;
        $elapsed = $nowTs - (int) ($pending['last_sent_at'] ?? 0);
        if ($elapsed < 30) {
            $wait = 30 - $elapsed;
            return response()->json([
                'success' => false,
                'message' => "Mohon tunggu {$wait} detik sebelum meminta kode OTP baru.",
                'wait_seconds' => $wait,
            ], 429);
        }

        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $mailError = $this->dispatchRegisterOtpEmail($normalizedEmail, $otp);
        if ($mailError !== null) {
            return response()->json([
                'success' => false,
                'message' => $mailError,
            ], 500);
        }

        $pending['otp_hash'] = Hash::make($otp);
        $pending['expires_at'] = $nowTs + 300;
        $pending['last_sent_at'] = $nowTs;
        $pending['attempts'] = 0;

        Cache::put($cacheKey, $pending, now()->addMinutes(15));

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP baru berhasil dikirim ke email Anda.',
            'data' => [
                'email' => $normalizedEmail,
                'expires_in_seconds' => 300,
            ],
        ], 200);
    }

    // --- AMBIL DATA PROFIL USER LENGKAP ---
    public function getProfile(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $request->user()
        ]);
    }

    // --- UPDATE PROFIL (NAMA, EMAIL, NO TELEPON, ALAMAT, & FOTO) ---
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        // 1. Validasi Input (Email Unik kecuali User Sendiri)
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users')->ignore($user->id),
            ],
            'no_telepon' => 'nullable|string|max:20',
            'no_wa' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:500',
            'nama_bank' => 'nullable|string|max:80',
            'no_rekening' => 'nullable|string|max:50',
            'atas_nama_rekening' => 'nullable|string|max:120',
            'no_dana' => 'nullable|string|max:25',
            'foto_profil' => 'nullable|image|max:3072',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // 2. Update Data
        $user->name = $request->name;
        $user->email = $request->email;

        if ($request->has('no_telepon') && $request->no_telepon !== null) {
            $user->no_telepon = $request->no_telepon;
        } elseif ($request->has('no_wa') && $request->no_wa !== null) {
            $user->no_telepon = $request->no_wa;
        }

        if ($request->has('alamat') && $request->alamat !== null) {
            $user->alamat = $request->alamat;
        }

        if ($request->has('nama_bank')) {
            $user->nama_bank = $request->nama_bank;
        }
        if ($request->has('no_rekening')) {
            $user->no_rekening = $request->no_rekening;
        }
        if ($request->has('atas_nama_rekening')) {
            $user->atas_nama_rekening = $request->atas_nama_rekening;
        }
        if ($request->has('no_dana')) {
            $user->no_dana = $request->no_dana;
        }

        // 3. Update Foto Profil
        if ($request->hasFile('foto_profil')) {
            if ($user->foto_profil && !preg_match('#^https?://#i', $user->foto_profil)) {
                Storage::disk('public')->delete($user->foto_profil);
            }
            $path = $request->file('foto_profil')->store('profil', 'public');
            $user->foto_profil = $path;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui!',
            'data' => $user
        ]);
    }

    // --- GANTI PASSWORD ---
    public function updatePassword(Request $request)
    {
        // Fleksibel menangani field password atau new_password
        $newPassword = $request->input('new_password', $request->input('password'));
        $confirmPassword = $request->input('new_password_confirmation', $request->input('password_confirmation'));

        $request->merge([
            'new_password' => $newPassword,
            'new_password_confirmation' => $confirmPassword,
        ]);

        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $user = $request->user();

        // 1. Cek apakah password lama benar?
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini salah.',
            ], 400);
        }

        // 2. Update Password
        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui!',
        ]);
    }

    // --- HAPUS AKUN SECARA PERMANEN ---
    public function deleteAccount(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid.',
            ], 401);
        }

        if ($user->role === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Akun administrator tidak dapat dihapus melalui API.',
            ], 403);
        }

        $photoPath = $user->foto_profil;

        try {
            DB::transaction(function () use ($user) {
                $uid = $user->id;

                // Lepaskan kepemilikan perangkat IoT (FK devices.user_id tanpa cascade)
                if (Schema::hasTable('devices')) {
                    DB::table('devices')->where('user_id', $uid)->update(['user_id' => null]);
                }

                // Bersihkan detail pesanan & ulasan produk milik petani jika masih tertaut
                if (Schema::hasTable('produk')) {
                    $produkIds = DB::table('produk')->where('user_id', $uid)->pluck('id');
                    if ($produkIds->isNotEmpty()) {
                        foreach (['detail_pesanan', 'keranjangs', 'ulasan_produk', 'mutasi_stok'] as $pTable) {
                            if (Schema::hasTable($pTable)) {
                                DB::table($pTable)->whereIn('produk_id', $produkIds)->delete();
                            }
                        }
                    }
                }

                if (Schema::hasTable('pesanan')) {
                    $pesananIds = DB::table('pesanan')->where('user_id', $uid)->pluck('id');
                    if ($pesananIds->isNotEmpty()) {
                        foreach (['pesan_orders', 'ulasan_produk', 'detail_pesanan'] as $oTable) {
                            if (Schema::hasTable($oTable)) {
                                DB::table($oTable)->whereIn('pesanan_id', $pesananIds)->delete();
                            }
                        }
                    }
                }

                // Bersihkan data turunan kebun/pembibitan sebelum hapus user
                // agar trigger audit MySQL tetap valid saat eksekusi
                $userOwnedTables = [
                    'monitoring_bibit',
                    'jadwal_perawatan_bibit',
                    'hasil_okulasi',
                    'bibit',
                    'monitoring_pertumbuhan',
                    'jadwal_perawatan_pohon',
                    'pohon_durian',
                    'jadwal_kebun',
                    'hasil_panen',
                    'lahan',
                    'stok_barang',
                    'biaya_operasional',
                    'mutasi_stok',
                    'keranjangs',
                    'ulasan_produk',
                    'pesan_orders',
                    'withdrawals',
                    'notifikasis',
                    'pesanan',
                    'produk',
                    'konten_edukasi',
                ];

                foreach ($userOwnedTables as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->where('user_id', $uid)->delete();
                    }
                }

                if (Schema::hasTable('chatbot_percakapan')) {
                    DB::table('chatbot_percakapan')->where('id_pengguna', $uid)->delete();
                }

                if (Schema::hasTable('market_chats')) {
                    DB::table('market_chats')
                        ->where('sender_id', $uid)
                        ->orWhere('receiver_id', $uid)
                        ->delete();
                }

                if (Schema::hasTable('audit_trail')) {
                    DB::table('audit_trail')->where('user_id', $uid)->update(['user_id' => null]);
                }

                // Cabut token & hapus user paling akhir di dalam transaksi atomik:
                // bila terjadi error, token ikut di-rollback sehingga user tidak ter-logout paksa.
                $user->tokens()->delete();
                $user->delete();
            });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Delete account failed for user ' . $user->id . ': ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus akun karena kendala data terkait. Silakan coba lagi.',
            ], 500);
        }

        if ($photoPath && !preg_match('#^https?://#i', $photoPath)) {
            try {
                Storage::disk('public')->delete($photoPath);
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'success' => true,
            'message' => 'Akun Anda berhasil dihapus secara permanen.'
        ]);
    }

    // --- LOGIN VIA GOOGLE (API SINKRON WEB) ---
    public function loginByGoogle(Request $request)
    {
        // 1. Wajib membawa Google ID token; identitas diambil dari token yang diverifikasi server,
        //    BUKAN dari email/google_id kiriman klien (yang dapat dipalsukan siapa pun).
        $validator = Validator::make($request->all(), [
            'id_token' => 'required|string|max:4096',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'id_token Google wajib dikirim', 'errors' => $validator->errors()], 422);
        }

        $klaim = app(GoogleIdTokenVerifier::class)->verifikasi($request->id_token);
        if ($klaim === GoogleIdTokenVerifier::BELUM_DIKONFIGURASI) {
            return response()->json(['success' => false, 'message' => 'Login Google belum dikonfigurasi di server'], 503);
        }
        if ($klaim === null) {
            return response()->json(['success' => false, 'message' => 'Token Google tidak valid'], 401);
        }

        $email = $klaim['email'];
        $googleId = $klaim['sub'];
        $name = trim($klaim['name']);
        $avatar = $klaim['picture'];

        if (User::where('email', $email)->first()?->adalahAkunUjiChatbot()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak',
            ], 403);
        }

        if (User::where('email', $email)->first()?->role === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak',
            ], 403);
        }

        // 2. Cari User berdasarkan Email
        $user = User::where('email', $email)->first();

        if ($user) {
            // Sinkronkan data provider Google sama seperti di web
            $user->provider = 'google';
            $user->provider_id = $googleId;
            if (!empty($avatar) && (empty($user->foto_profil) || str_starts_with($user->foto_profil, 'http'))) {
                $user->foto_profil = $avatar;
            }
            if (empty($user->email_verified_at)) {
                $user->email_verified_at = now();
            }
            $user->save();
        } else {
            // Buat User Baru persis seperti alur Socialite di routes/web.php
            $user = User::create([
                'name' => !empty($name) ? $name : explode('@', $email)[0],
                'email' => $email,
                'provider' => 'google',
                'provider_id' => $googleId,
                'foto_profil' => $avatar,
                'email_verified_at' => now(),
                'role' => 'user',
                'password' => Hash::make(\Illuminate\Support\Str::random(40)),   // acak; akun Google masuk lewat token, bukan kata sandi
                'no_telepon' => null,
            ]);
        }

        // 3. Buat Personal Access Token Sanctum untuk sesi mobile
        $token = $user->createToken('auth_token')->plainTextToken;
        AuditTrailService::logLogin($user, 'mobile_google', $request);

        return response()->json([
            'success' => true,
            'message' => 'Login dengan Akun Google Berhasil!',
            'data' => [
                'user' => $user,
                'token' => $token
            ]
        ]);
    }

    // --- TUKAR KODE SEKALI PAKAI GOOGLE WEBVIEW DENGAN SANCTUM TOKEN ---
    public function exchangeGoogleMobileCode(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:48',
        ]);

        $userId = Cache::pull("google_mobile_code:{$request->code}");
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Kode otentikasi tidak valid atau sudah kedaluwarsa.',
            ], 401);
        }

        $user = User::find($userId);
        if (!$user || $user->role === 'admin' || $user->adalahAkunUjiChatbot()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        AuditTrailService::logLogin($user, 'mobile_google_web', $request);

        return response()->json([
            'success' => true,
            'message' => 'Login dengan Akun Google Berhasil!',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ]);
    }
}

