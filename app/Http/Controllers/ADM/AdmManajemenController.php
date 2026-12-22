<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Lahan;
use App\Models\User;
use App\Services\MnjAuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Controller Admin Manajemen (`role: admin_mnj`) sesuai rancangan skripsi:
 * 1. Dashboard Admin
 * 2. Kelola Data Pengguna MNJ (Tambah, Ubah, Hapus + tercatat ke audit_logs Hash Chain)
 * 3. Audit Log & Verifikasi Hash Chain (via AdmAuditLogHashController)
 */
class AdmManajemenController extends Controller
{
    private const ALLOWED_MNJ_ROLES = ['pekebun', 'admin_mnj'];

    public function dashboard()
    {
        $stats = [
            'total_pengguna' => User::bukanAkunUjiChatbot()->whereIn('role', self::ALLOWED_MNJ_ROLES)->count(),
            'total_pekebun'  => User::bukanAkunUjiChatbot()->where('role', 'pekebun')->count(),
            'total_admin'    => User::bukanAkunUjiChatbot()->where('role', 'admin_mnj')->count(),
            'total_lahan'    => Lahan::count(),
            'total_audit'    => AuditLog::count(),
            'audit_hari_ini' => AuditLog::whereDate('waktu', today())->count(),
            'audit_mutasi'   => AuditLog::whereIn('aktivitas', ['INSERT', 'UPDATE', 'DELETE'])->count(),
        ];

        $chainVerification = MnjAuditLogService::verifyHashChain();

        $recentLogs = AuditLog::with('user')
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('adm_mnj.dashboard', compact('stats', 'chainVerification', 'recentLogs'));
    }

    public function indexPengguna(Request $request)
    {
        $query = User::bukanAkunUjiChatbot()->whereIn('role', self::ALLOWED_MNJ_ROLES)
            ->withCount('lahan');

        if ($request->filled('role') && in_array($request->input('role'), self::ALLOWED_MNJ_ROLES, true)) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('username', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }

        $users = $query->orderByRaw("CASE WHEN role = 'admin_mnj' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('adm_mnj.pengguna.index', compact('users'));
    }

    public function createPengguna()
    {
        return view('adm_mnj.pengguna.create');
    }

    public function storePengguna(Request $request)
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'username'   => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email'      => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
            'role'       => ['required', Rule::in(self::ALLOWED_MNJ_ROLES)],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'alamat'     => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::create([
            'name'              => $validated['name'],
            'username'          => !empty($validated['username']) ? $validated['username'] : null,
            'email'             => $validated['email'],
            'password'          => Hash::make($validated['password']),
            'role'              => $validated['role'],
            'no_telepon'        => $validated['no_telepon'] ?? null,
            'alamat'            => $validated['alamat'] ?? null,
            'email_verified_at' => now(),
        ]);

        MnjAuditLogService::log(
            modul: 'data_pengguna',
            aktivitas: 'INSERT',
            userId: Auth::id(),
            idRecord: $user->id,
            dataLama: null,
            dataBaru: $this->safeUserSnapshot($user),
            keterangan: "Admin menambahkan pengguna MNJ {$user->name} ({$user->role})",
            ipAddress: $request->ip()
        );

        return redirect()
            ->route('admin-mnj.pengguna.index')
            ->with('success', "Data pengguna {$user->name} berhasil ditambahkan dan tercatat di Audit Log.");
    }

    public function editPengguna(User $user)
    {
        $this->ensureMnjUser($user);

        return view('adm_mnj.pengguna.edit', compact('user'));
    }

    public function updatePengguna(Request $request, User $user)
    {
        $this->ensureMnjUser($user);

        $oldSnapshot = $this->safeUserSnapshot($user);

        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'username'   => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email'      => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'   => ['nullable', 'string', 'min:8', 'confirmed'],
            'role'       => ['required', Rule::in(self::ALLOWED_MNJ_ROLES)],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'alamat'     => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'name'       => $validated['name'],
            'username'   => !empty($validated['username']) ? $validated['username'] : null,
            'email'      => $validated['email'],
            'role'       => $validated['role'],
            'no_telepon' => $validated['no_telepon'] ?? null,
            'alamat'     => $validated['alamat'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);
        $user->refresh();

        MnjAuditLogService::log(
            modul: 'data_pengguna',
            aktivitas: 'UPDATE',
            userId: Auth::id(),
            idRecord: $user->id,
            dataLama: $oldSnapshot,
            dataBaru: $this->safeUserSnapshot($user),
            keterangan: "Admin memperbarui data pengguna MNJ {$user->name} ({$user->role})",
            ipAddress: $request->ip()
        );

        return redirect()
            ->route('admin-mnj.pengguna.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui dan tercatat di Audit Log.");
    }

    public function destroyPengguna(Request $request, User $user)
    {
        $this->ensureMnjUser($user);

        if ((int) $user->id === (int) Auth::id()) {
            return redirect()
                ->route('admin-mnj.pengguna.index')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
        }

        $oldSnapshot = $this->safeUserSnapshot($user);
        $targetId = $user->id;
        $targetName = $user->name;
        $targetRole = $user->role;

        $user->delete();

        MnjAuditLogService::log(
            modul: 'data_pengguna',
            aktivitas: 'DELETE',
            userId: Auth::id(),
            idRecord: $targetId,
            dataLama: $oldSnapshot,
            dataBaru: null,
            keterangan: "Admin menghapus pengguna MNJ {$targetName} ({$targetRole})",
            ipAddress: $request->ip()
        );

        return redirect()
            ->route('admin-mnj.pengguna.index')
            ->with('success', "Data pengguna {$targetName} berhasil dihapus dan tercatat di Audit Log.");
    }

    private function ensureMnjUser(User $user): void
    {
        if (!in_array($user->role, self::ALLOWED_MNJ_ROLES, true)) {
            abort(403, 'Akun ini bukan bagian dari modul Manajemen Kebun (MNJ).');
        }
    }

    private function safeUserSnapshot(User $user): array
    {
        return [
            'name'       => $user->name,
            'username'   => $user->username,
            'email'      => $user->email,
            'role'       => $user->role,
            'no_telepon' => $user->no_telepon,
            'alamat'     => $user->alamat,
        ];
    }
}
