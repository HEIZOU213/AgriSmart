<x-admin-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-900 leading-tight">
            {{ __('Kelola Akun Pengguna') }}
        </h2>
        {{-- Tombol Tambah dihapus dari sini agar lebih rapi --}}
    </x-slot>

    <div class="py-6">
        
        @if (session('success'))
            <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            
            {{-- KARTU PETANI (HIJAU) --}}
            <a href="{{ route('admin.users.petani') }}" class="group bg-white rounded-2xl shadow-sm hover:border-green-400 border border-slate-200 h-64 flex flex-col justify-center items-center text-center cursor-pointer transition-colors p-6">
                <div class="w-16 h-16 mx-auto bg-green-50 text-green-600 rounded-xl flex items-center justify-center mb-4 group-hover:bg-green-600 group-hover:text-white transition-colors">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                </div>
                <h3 class="text-xl font-bold text-slate-900 group-hover:text-green-700">Akun Pekebun Durian</h3>
                <p class="text-slate-500 mt-1.5 text-sm">Kelola {{ $countPetani }} mitra pekebun</p>
                <span class="mt-4 inline-block text-xs font-bold uppercase tracking-wider text-green-700 bg-green-50 px-3 py-1 rounded-full border border-green-200">
                    + Tambah / Edit Pekebun
                </span>
            </a>

            {{-- KARTU KONSUMEN --}}
            <a href="{{ route('admin.users.konsumen') }}" class="group bg-white rounded-2xl shadow-sm hover:border-green-400 border border-slate-200 h-64 flex flex-col justify-center items-center text-center cursor-pointer transition-colors p-6">
                <div class="w-16 h-16 mx-auto bg-green-50 text-green-600 rounded-xl flex items-center justify-center mb-4 group-hover:bg-green-600 group-hover:text-white transition-colors">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                </div>
                <h3 class="text-xl font-bold text-slate-900 group-hover:text-green-700">Akun Konsumen</h3>
                <p class="text-slate-500 mt-1.5 text-sm">Kelola {{ $countKonsumen }} pembeli terdaftar</p>
                <span class="mt-4 inline-block text-xs font-bold uppercase tracking-wider text-green-700 bg-green-50 px-3 py-1 rounded-full border border-green-200">
                    Lihat Daftar Pembeli
                </span>
            </a>

        </div>
    </div>
</x-admin-layout>
