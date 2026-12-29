<?php

namespace App\Http\Controllers\ADM;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdmUserController extends Controller
{
    /**
     * Halaman Utama: Pilihan Kategori Akun (Box Menu)
     */
    public function index()
    {
        // Hitung jumlah untuk ditampilkan di badge
        $countPetani = User::bukanAkunUjiChatbot()->where('role', 'pekebun')->count();
        $countKonsumen = User::bukanAkunUjiChatbot()->where('role', 'user')->count();

        return view('adm.adm_users.index', compact('countPetani', 'countKonsumen'));
    }

    /**
     * Halaman Khusus Daftar Pekebun
     */
    public function listPetani()
    {
        $users = User::bukanAkunUjiChatbot()->where('role', 'pekebun')->orderBy('created_at', 'desc')->paginate(12);
        $title = 'Daftar Mitra Pekebun';
        $roleType = 'pekebun'; // Untuk styling warna hijau
        
        return view('adm.adm_users.list', compact('users', 'title', 'roleType'));
    }

    /**
     * Halaman Khusus Daftar Konsumen
     */
    public function listKonsumen()
    {
        $users = User::bukanAkunUjiChatbot()->where('role', 'user')->orderBy('created_at', 'desc')->paginate(12);
        $title = 'Daftar Konsumen';
        $roleType = 'user'; // Untuk styling warna kuning
        
        return view('adm.adm_users.list', compact('users', 'title', 'roleType'));
    }

    // --- CRUD Functions (Create, Store, Edit, Update, Destroy) Tetap Sama ---

    public function create()
    {
        return view('adm.adm_users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|max:50|alpha_dash|unique:users,username',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,pekebun,user',
            'no_telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:500',
            'nama_bank' => 'nullable|string|max:80',
            'no_rekening' => 'nullable|string|max:50',
            'atas_nama_rekening' => 'nullable|string|max:120',
            'no_dana' => 'nullable|string|max:25',
        ]);

        $user = User::create([
            'name' => $request->name,
            'username' => $request->filled('username') ? $request->username : null,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'no_telepon' => $request->filled('no_telepon') ? trim((string) $request->no_telepon) : null,
            'alamat' => $request->filled('alamat') ? trim((string) $request->alamat) : null,
            'nama_bank' => $request->filled('nama_bank') ? trim((string) $request->nama_bank) : null,
            'no_rekening' => $request->filled('no_rekening') ? trim((string) $request->no_rekening) : null,
            'atas_nama_rekening' => $request->filled('atas_nama_rekening') ? trim((string) $request->atas_nama_rekening) : null,
            'no_dana' => $request->filled('no_dana') ? trim((string) $request->no_dana) : null,
        ]);

        AuditTrailService::log(
            modul: 'manajemen_pengguna',
            jenisAktivitas: 'INSERT',
            userId: auth()->id(),
            idRecord: $user->id,
            dataLama: null,
            dataBaru: ['name' => $user->name, 'username' => $user->username, 'email' => $user->email, 'role' => $user->role],
            keterangan: "Admin menambahkan akun {$user->name} ({$user->role}).",
            ipAddress: $request->ip()
        );

        // Redirect kembali ke halaman list yang sesuai
        if($request->role == 'pekebun') return redirect()->route('admin.users.petani')->with('success', 'Akun Pekebun berhasil dibuat.');
        if($request->role == 'user') return redirect()->route('admin.users.konsumen')->with('success', 'Akun Konsumen berhasil dibuat.');
        
        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna berhasil dibuat.');
    }

    public function show(string $id)
    {
        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            abort(403, 'Anda tidak dapat mengedit akun Anda sendiri dari sini.');
        }
        return view('adm.adm_users.edit', compact('user'));
    }

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role' => 'required|in:admin,pekebun,user',
            'no_telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:500',
            'nama_bank' => 'nullable|string|max:80',
            'no_rekening' => 'nullable|string|max:50',
            'atas_nama_rekening' => 'nullable|string|max:120',
            'no_dana' => 'nullable|string|max:25',
        ]);

        $oldData = ['name' => $user->name, 'username' => $user->username, 'email' => $user->email, 'role' => $user->role];

        $user->name = $request->name;
        $user->username = $request->filled('username') ? $request->username : null;
        $user->email = $request->email;
        $user->role = $request->role;
        $user->no_telepon = $request->filled('no_telepon') ? trim((string) $request->no_telepon) : null;
        $user->alamat = $request->filled('alamat') ? trim((string) $request->alamat) : null;
        $user->nama_bank = $request->filled('nama_bank') ? trim((string) $request->nama_bank) : null;
        $user->no_rekening = $request->filled('no_rekening') ? trim((string) $request->no_rekening) : null;
        $user->atas_nama_rekening = $request->filled('atas_nama_rekening') ? trim((string) $request->atas_nama_rekening) : null;
        $user->no_dana = $request->filled('no_dana') ? trim((string) $request->no_dana) : null;
        
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }
        $user->save();

        AuditTrailService::log(
            modul: 'manajemen_pengguna',
            jenisAktivitas: 'UPDATE',
            userId: auth()->id(),
            idRecord: $user->id,
            dataLama: $oldData,
            dataBaru: ['name' => $user->name, 'username' => $user->username, 'email' => $user->email, 'role' => $user->role],
            keterangan: "Admin memperbarui akun {$user->name}.",
            ipAddress: $request->ip()
        );

        // Redirect cerdas kembali ke list yang sesuai
        if($user->role == 'pekebun') return redirect()->route('admin.users.petani')->with('success', 'Data Pekebun diperbarui.');
        if($user->role == 'user') return redirect()->route('admin.users.konsumen')->with('success', 'Data Konsumen diperbarui.');

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            abort(403, 'Anda tidak dapat menghapus akun Anda sendiri!');
        }

        $role = $user->role; // Simpan role sebelum dihapus untuk redirect
        $oldData = ['name' => $user->name, 'username' => $user->username, 'email' => $user->email, 'role' => $role];
        $deletedId = $user->id;
        $deletedName = $user->name;
        $user->delete();

        AuditTrailService::log(
            modul: 'manajemen_pengguna',
            jenisAktivitas: 'DELETE',
            userId: auth()->id(),
            idRecord: $deletedId,
            dataLama: $oldData,
            dataBaru: null,
            keterangan: "Admin menghapus akun {$deletedName} ({$role})."
        );

        if($role == 'pekebun') return redirect()->route('admin.users.petani')->with('success', 'Akun Pekebun dihapus.');
        if($role == 'user') return redirect()->route('admin.users.konsumen')->with('success', 'Akun Konsumen dihapus.');

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna berhasil dihapus.');
    }
}

