<x-admin-mnj-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin-mnj.pengguna.index') }}" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-600 hover:text-green-700 text-xs font-bold shadow-sm">
                &larr; Kembali
            </a>
            <div>
                <h2 class="font-bold text-xl text-slate-900">Ubah Data Pengguna #{{ $user->id }}</h2>
                <p class="text-xs text-slate-500">Pembaruan data pengguna akan tercatat ke tabel <code>audit_logs</code>.</p>
            </div>
        </div>
    </x-slot>

    @if($errors->any())
        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-800 text-xs shadow-sm">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <form method="POST" action="{{ route('admin-mnj.pengguna.update', $user) }}" class="space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 outline-none focus:border-green-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Username</label>
                    <input type="text" name="username" value="{{ old('username', $user->username) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 outline-none focus:border-green-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Email *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 outline-none focus:border-green-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Hak Akses *</label>
                    <select name="role" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 outline-none focus:border-green-500">
                        <option value="pekebun" {{ old('role', $user->role) === 'pekebun' ? 'selected' : '' }}>Pemilik Kebun (pekebun)</option>
                        <option value="admin_mnj" {{ old('role', $user->role) === 'admin_mnj' ? 'selected' : '' }}>Admin Manajemen (admin_mnj)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Password Baru (opsional)</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tidak diubah" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 outline-none focus:border-green-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" placeholder="Ulangi password baru" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 outline-none focus:border-green-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">No. Telepon</label>
                    <input type="text" name="no_telepon" value="{{ old('no_telepon', $user->no_telepon) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 outline-none focus:border-green-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Alamat</label>
                    <input type="text" name="alamat" value="{{ old('alamat', $user->alamat) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 outline-none focus:border-green-500">
                </div>
            </div>

            <div class="pt-2 flex items-center gap-2">
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-sm transition">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin-mnj.pengguna.index') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-admin-mnj-layout>
