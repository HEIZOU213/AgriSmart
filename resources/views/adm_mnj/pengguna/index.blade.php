<x-admin-mnj-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-xl text-slate-900">Kelola Data Pengguna (Modul MNJ)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Menambah, mengubah, dan menghapus akun pengguna MNJ (<code>pekebun</code> &amp; <code>admin_mnj</code>). Setiap perubahan tercatat di <code>audit_logs</code>.</p>
            </div>
            <a href="{{ route('admin-mnj.pengguna.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                + Tambah Pengguna
            </a>
        </div>
    </x-slot>

    @if(session('success'))
        <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-800 text-xs font-bold shadow-sm">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-800 text-xs font-bold shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    <form method="GET" action="{{ route('admin-mnj.pengguna.index') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Peran / Hak Akses</label>
                <select name="role" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
                    <option value="">Semua Role MNJ</option>
                    <option value="pekebun" {{ request('role') === 'pekebun' ? 'selected' : '' }}>Pemilik Kebun (pekebun)</option>
                    <option value="admin_mnj" {{ request('role') === 'admin_mnj' ? 'selected' : '' }}>Admin Manajemen (admin_mnj)</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Cari Nama / Username / Email</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik kata kunci..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl transition">Filter</button>
                <a href="{{ route('admin-mnj.pengguna.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">Reset</a>
            </div>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-4 py-3.5 font-bold uppercase">ID</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Nama</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Username</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Email</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Hak Akses</th>
                        <th class="px-4 py-3.5 font-bold uppercase text-center">Lahan</th>
                        <th class="px-4 py-3.5 font-bold uppercase text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-slate-500">#{{ $u->id }}</td>
                            <td class="px-4 py-3 font-bold text-slate-800">{{ $u->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $u->username ?: '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $u->email }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $u->role === 'admin_mnj' ? 'bg-slate-900 text-white' : 'bg-green-100 text-green-800' }}">
                                    {{ $u->role === 'admin_mnj' ? 'Admin (admin_mnj)' : 'Pemilik Kebun (pekebun)' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center font-bold text-slate-700">{{ $u->lahan_count }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin-mnj.pengguna.edit', $u) }}"
                                       class="px-3 py-1.5 bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white rounded-lg font-bold transition">
                                        Ubah
                                    </a>
                                    @if((int) $u->id !== (int) auth()->id())
                                        <form action="{{ route('admin-mnj.pengguna.destroy', $u) }}" method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus akun {{ $u->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white rounded-lg font-bold transition">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data pengguna MNJ.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</x-admin-mnj-layout>
