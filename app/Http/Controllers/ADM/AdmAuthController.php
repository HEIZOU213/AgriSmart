<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use App\Services\AuditTrailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdmAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.admin-login');
    }

    public function login(Request $request)
    {
        // 1. Validasi Input (mendukung Email atau Username)
        $request->validate([
            'email'   => 'required|string',
            'password' => 'required'
        ]);

        $loginField = filter_var($request->email, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // 2. Kredensial khusus ADMIN
        $credentials = [
            $loginField => $request->email,
            'password'  => $request->password,
            'role'      => 'admin',
        ];

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            AuditTrailService::logLogin(Auth::user(), 'admin_panel', $request);
            return redirect()->route('admin.dashboard');
        }

        // 3. Jika Gagal Login
        $targetUser = \App\Models\User::where($loginField, $request->email)->first();
        AuditTrailService::logFailedLogin((string) $request->email, $targetUser, 'Login Master Control Admin gagal', $request);
        return back()->withErrors([
            'email' => 'Kredensial tidak cocok atau akun bukan admin.',
        ]);
    }
}

