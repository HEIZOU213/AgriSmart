<?php

namespace App\Http\Controllers\AUTH;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use App\Mail\OtpResetPasswordMail;
use App\Services\AuditTrailService;
use Carbon\Carbon;

class AuthForgotPasswordController extends Controller
{
    /**
     * Tampilkan form untuk memasukkan email.
     */
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim OTP ke email user.
     */
    public function sendResetOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $normalizedEmail = strtolower(trim((string) $request->email));
        $user = User::where('email', $normalizedEmail)->first();

        if ($user && !$user->adalahAkunUjiChatbot()) {
            // Generate OTP kriptografis
            $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

            // Simpan OTP ke tabel users
            $user->update([
                'otp' => $otp,
                'otp_expires_at' => Carbon::now()->addMinutes(5)
            ]);

            // Kirim Email
            try {
                Mail::to($user->email)->send(new OtpResetPasswordMail($otp));
            } catch (\Exception $e) {
                \Log::error('Gagal mengirim email OTP reset: ' . $e->getMessage());
            }
        }

        // Simpan email di session untuk tahap verifikasi (respons seragam untuk semua email)
        session(['reset_email' => $normalizedEmail]);

        return redirect()->route('password.verify')->with('success', 'Jika email terdaftar, kode OTP telah dikirim ke email Anda.');
    }

    /**
     * Tampilkan form verifikasi OTP.
     */
    public function showVerifyForm()
    {
        if (!session()->has('reset_email')) {
            return redirect()->route('password.request');
        }

        return view('auth.verify-reset-otp');
    }

    /**
     * Verifikasi OTP.
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|numeric|digits:6',
        ]);

        $email = session('reset_email');
        if (!$email) {
            return redirect()->route('password.request')->withErrors(['email' => 'Sesi habis, silakan ulangi proses.']);
        }

        $user = User::where('email', $email)->first();

        // Cek validitas OTP dengan pesan seragam agar tidak membocorkan keberadaan email
        if (!$user || $user->adalahAkunUjiChatbot() || empty($user->otp) || !hash_equals((string) $user->otp, (string) $request->otp)) {
            return back()->withErrors(['otp' => 'Kode OTP salah atau tidak berlaku.'])->withInput();
        }

        if (Carbon::now()->greaterThan($user->otp_expires_at)) {
            return back()->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Silakan minta ulang.'])->withInput();
        }

        // OTP valid, beri izin untuk reset password
        session(['can_reset_password' => true]);

        // Opsional: Hapus OTP setelah digunakan (keamanan tambahan)
        $user->update([
            'otp' => null,
            'otp_expires_at' => null
        ]);

        return redirect()->route('password.reset')->with('success', 'Verifikasi berhasil. Silakan buat kata sandi baru.');
    }

    /**
     * Tampilkan form pembuatan kata sandi baru.
     */
    public function showResetForm()
    {
        if (!session()->has('can_reset_password') || !session()->has('reset_email')) {
            return redirect()->route('password.request')->withErrors(['email' => 'Akses ditolak. Silakan verifikasi OTP terlebih dahulu.']);
        }

        return view('auth.reset-password');
    }

    /**
     * Simpan kata sandi baru.
     */
    public function resetPassword(Request $request)
    {
        if (!session()->has('can_reset_password') || !session()->has('reset_email')) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $email = session('reset_email');
        $user = User::where('email', $email)->first();

        if (!$user || $user->adalahAkunUjiChatbot()) {
            return redirect()->route('password.request');
        }

        // Update password
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        AuditTrailService::logPasswordReset($user, $request);

        // Bersihkan session
        session()->forget(['reset_email', 'can_reset_password']);

        return redirect()->route('login')->with('success', 'Kata sandi berhasil direset! Silakan masuk dengan kata sandi baru.');
    }
}


