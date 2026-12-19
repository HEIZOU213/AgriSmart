<x-admin-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.users.index') }}" class="px-3 py-2 bg-slate-100 rounded-xl text-slate-600 hover:text-green-700 hover:bg-green-50 font-bold text-sm transition">
                    &larr; Kembali
                </a>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">
                    {{ $title }}
                </h2>
            </div>
            
            {{-- Tombol Tambah (Hanya untuk Pekebun) --}}
            @if($roleType === 'pekebun')
                <a href="{{ route('admin.users.create') }}" class="inline-flex items-center px-5 py-2.5 bg-green-600 text-white text-sm font-bold rounded-xl hover:bg-green-700 shadow-sm transition">
                    + Tambah Pekebun Baru
                </a>
            @endif
        </div>
    </x-slot>

    <div class="text-slate-900">
        
        @if (session('success'))
            <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        {{-- TABEL LIST --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full min-w-[700px] divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-slate-700 uppercase tracking-wider whitespace-nowrap">Profil</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-slate-700 uppercase tracking-wider whitespace-nowrap">Kontak</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-slate-700 uppercase tracking-wider whitespace-nowrap">Bergabung</th>
                            <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-slate-700 uppercase tracking-wider whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                        @forelse ($users as $user)
                            <tr class="hover:bg-slate-50 transition-colors duration-150">
                                {{-- Profil --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            @if($user->foto_profil)
                                                <img class="h-10 w-10 rounded-full object-cover ring-2 ring-slate-100" src="{{ $user->foto_profil_url }}">
                                            @else
                                                <div class="h-10 w-10 rounded-full bg-green-50 flex items-center justify-center text-green-600 font-bold text-lg border border-green-100">
                                                    {{ substr($user->name, 0, 1) }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-bold text-slate-900">{{ $user->name }}</div>
                                            <div class="text-xs text-slate-500">
                                                @if($user->username)
                                                    <span class="font-mono text-green-700 font-semibold">{{ '@' . $user->username }}</span> &bull;
                                                @endif
                                                <span class="capitalize">{{ $user->role }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Kontak --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-slate-900">{{ $user->email }}</div>
                                    @if($user->no_telepon)
                                        <div class="text-xs text-slate-500 mt-0.5">{{ $user->no_telepon }}</div>
                                    @endif
                                </td>

                                {{-- Bergabung --}}
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                    <span class="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-full text-xs font-medium">
                                        {{ $user->created_at->format('d M Y') }}
                                    </span>
                                </td>

                                {{-- Aksi --}}
                                <td class="px-6 py-4 whitespace-nowrap text-center text-xs font-semibold">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('admin.users.edit', $user->id) }}" class="px-3 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 rounded-lg transition-colors">
                                            Edit
                                        </a>
                                        
                                        <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" data-confirm="Hapus akun {{ $user->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white rounded-lg transition-colors">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-sm text-slate-400">
                                    Belum ada data {{ $roleType }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($users->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $users->links() }}
            </div>
            @endif
        </div>
    </div>
</x-admin-layout>
