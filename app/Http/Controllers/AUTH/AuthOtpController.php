<?php

namespace App\Http\Controllers\AUTH;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Mail\OtpLoginMail;
use App\Services\AuditTrailService;
use Carbon\Carbon;

class AuthOtpController extends Controller
{
    // 1. Tampilkan Halaman Login
    public function showLoginForm()
    {
        return view('auth.custom-login');
    }

    // 2. PROSES LOGIN
    public function loginWithPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required',
        ], [
            'email.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $login = trim((string) $request->email);
        $user = User::where('email', $login)->orWhere('username', $login)->first();

        if (!$user) {
            AuditTrailService::logFailedLogin($login, null, 'Akun tidak ditemukan (OTP/Web)', $request);
            return back()->withErrors(['email' => 'Email atau username ini belum terdaftar.'])->withInput();
        }

        if ($user->adalahAkunUjiChatbot()) {
            AuditTrailService::logFailedLogin($login, $user, 'Akun khusus pengujian chatbot ditolak login manusia', $request);
            return back()->withErrors(['email' => 'Email atau username ini belum terdaftar.'])->withInput();
        }

        // Cek Password
        if (!Hash::check($request->password, $user->password)) {
            AuditTrailService::logFailedLogin($login, $user, 'Kata sandi salah (OTP/Web)', $request);
            return back()->withErrors(['password' => 'Kata sandi salah.']);
        }

        // --- LOGIKA OTP ENABLED/DISABLED ---
        if (!filter_var(config('auth.otp_enabled', false), FILTER_VALIDATE_BOOLEAN)) {
            // Jika OTP dimatikan, langsung login
            Auth::login($user);
            $request->session()->regenerate();
            AuditTrailService::logLogin($user, 'web', $request);
            return $this->redirectBasedOnRole($user);
        }

        // --- JIKA OTP AKTIF, KIRIM OTP ---
        $otp = random_int(100000, 999999);

        $user->update([
            'otp' => $otp,
            'otp_expires_at' => Carbon::now()->addMinutes(5)
        ]);

        session(['otp_last_sent' => now(), 'otp_email' => $user->email]);

        try {
            Mail::to($user->email)->send(new OtpLoginMail($otp));
        } catch (\Exception $e) {
            \Log::error('Gagal mengirim email OTP login: ' . $e->getMessage());
            return back()->withErrors(['email' => 'Gagal mengirim email OTP: ' . $e->getMessage()]);
        }

        return redirect()->route('otp.verify');
    }

    // 3. Tampilkan Halaman Input OTP
    public function showVerifyForm()
    {
        // Proteksi jika OTP dimatikan tapi user mencoba akses manual route ini
        if (!filter_var(config('auth.otp_enabled', false), FILTER_VALIDATE_BOOLEAN)) {
            return redirect()->route('login');
        }

        $email = session('otp_email');
        if (!$email) {
            return redirect()->route('login');
        }

        $user = User::where('email', $email)->first();

        return view('auth.verify-otp', [
            'expires_at' => $user->otp_expires_at,
            'waitTime' => 0 // Tombol resend langsung aktif
        ]);
    }

    // 4. Proses Verifikasi Kode OTP
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|numeric|digits:6'
        ]);

        $email = session('otp_email');
        $user = User::where('email', $email)->first();

        if (!$user) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi habis.']);
        }

        if ($user->adalahAkunUjiChatbot()) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi habis.']);
        }

        // Cek OTP dan Masa Berlaku
        if ($user->otp == $request->otp && Carbon::now()->lessThanOrEqualTo($user->otp_expires_at)) {
            
            Auth::login($user);
            AuditTrailService::logLogin($user, 'otp', $request);

            // Bersihkan data
            $user->update(['otp' => null, 'otp_expires_at' => null]);
            session()->forget(['otp_email', 'otp_last_sent']);

            return $this->redirectBasedOnRole($user);
        }

        AuditTrailService::logFailedLogin((string) $email, $user, 'Kode OTP salah atau kedaluwarsa', $request);
        return back()->withErrors(['otp' => 'Kode salah atau sudah kedaluwarsa.']);
    }

    // 5. Resend OTP via AJAX
    public function resendOtp()
    {
        $email = session('otp_email');
        if (!$email || !filter_var(config('auth.otp_enabled', false), FILTER_VALIDATE_BOOLEAN)) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 401);
        }

        $user = User::where('email', $email)->first();
        if (!$user || $user->adalahAkunUjiChatbot()) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 401);
        }
        $otp = random_int(100000, 999999);
        
        $user->update([
            'otp' => $otp,
            'otp_expires_at' => Carbon::now()->addMinutes(5)
        ]);

        try {
            Mail::to($user->email)->send(new OtpLoginMail($otp));
            return response()->json(['status' => 'success', 'message' => 'Kode OTP baru berhasil dikirim!']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Gagal mengirim email.'], 500);
        }
    }

    /**
     * Helper untuk redirect berdasarkan role (Agar DRY - Don't Repeat Yourself)
     */
    private function redirectBasedOnRole($user)
    {
        return match ($user->role) {
            'admin'     => redirect()->route('admin.dashboard'),
            'admin_mnj' => redirect()->route('admin-mnj.dashboard'),
            'pekebun'   => redirect()->route('portal.index'), // <-- Diubah ke Portal
            'user'      => redirect()->route('homepage'),
            default     => redirect()->route('homepage'),
        };
    }
}

