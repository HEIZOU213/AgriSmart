<x-admin-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-xl text-slate-900 leading-tight">
                {{ __('Edit Pengguna: ') }} <span class="text-green-700">{{ $user->name }}</span>
            </h2>
            <a href="{{ route('admin.users.index') }}" 
               class="text-sm font-bold text-slate-500 hover:text-green-600 transition-colors">
                &larr; Kembali ke Daftar Pengguna
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        
        {{-- Menampilkan Error Validasi (jika ada) --}}
        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl shadow-sm">
                <strong class="font-bold">Whoops!</strong> Ada masalah dengan input Anda.<br><br>
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            {{-- Form ini mengirim data ke Admin\UserController@update --}}
            <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
                @csrf 
                @method('PUT') {{-- Metode Wajib untuk Update --}}
                
                <div class="space-y-5">
                    {{-- Nama --}}
                    <div>
                        <label for="name" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Lengkap</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" 
                               class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Username --}}
                    <div>
                        <label for="username" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Username (Opsional)</label>
                        <input type="text" id="username" name="username" value="{{ old('username', $user->username) }}" placeholder="contoh: syahri_petani"
                               class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                        @error('username')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" 
                               class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Password Baru (Opsional)</label>
                        <input type="password" id="password" name="password" 
                               class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                        <p class="mt-1 text-xs text-slate-400">Kosongkan jika Anda tidak ingin mengubah password.</p>
                        @error('password')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Role (Peran) --}}
                    <div>
                        <label for="role" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Role (Peran)</label>
                        <x-custom-dropdown 
                            name="role" 
                            id="role" 
                            :options="[
                                'pekebun' => 'Pekebun',
                                'user' => 'User'
                            ]" 
                            :value="old('role', $user->role)" 
                            required 
                        />
                        @error('role')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Kontak, Lokasi Kebun & Rekening Pembayaran (Khusus Pekebun / Opsional) --}}
                    <div class="pt-4 border-t border-slate-100 space-y-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Kontak &amp; Rekening Pembayaran (Khusus Akun Pekebun / Petani)</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Data ini tersinkronisasi otomatis ke halaman checkout pembeli di aplikasi mobile.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="no_telepon" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">No. Telepon / WhatsApp</label>
                                <input type="text" id="no_telepon" name="no_telepon" value="{{ old('no_telepon', $user->no_telepon) }}" placeholder="contoh: 081234567890"
                                       class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                            </div>
                            <div>
                                <label for="alamat" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Alamat / Lokasi Kebun</label>
                                <input type="text" id="alamat" name="alamat" value="{{ old('alamat', $user->alamat) }}" placeholder="contoh: Desa Selat Baru, Kec. Bantan, Bengkalis"
                                       class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="nama_bank" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Bank</label>
                                <input type="text" id="nama_bank" name="nama_bank" value="{{ old('nama_bank', $user->nama_bank) }}" placeholder="contoh: BRI / BCA / BNI / Mandiri"
                                       class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                            </div>
                            <div>
                                <label for="no_rekening" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nomor Rekening Bank</label>
                                <input type="text" id="no_rekening" name="no_rekening" value="{{ old('no_rekening', $user->no_rekening) }}" placeholder="contoh: 1234567890"
                                       class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="atas_nama_rekening" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Atas Nama Rekening</label>
                                <input type="text" id="atas_nama_rekening" name="atas_nama_rekening" value="{{ old('atas_nama_rekening', $user->atas_nama_rekening) }}" placeholder="contoh: Syahri"
                                       class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                            </div>
                            <div>
                                <label for="no_dana" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nomor Akun DANA</label>
                                <input type="text" id="no_dana" name="no_dana" value="{{ old('no_dana', $user->no_dana) }}" placeholder="contoh: 081234567890"
                                       class="block w-full rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-100 transition">
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Simpan --}}
                    <div class="flex justify-end pt-4 border-t border-slate-100 mt-6">
                        <button type="submit" 
                                class="px-6 py-2.5 bg-green-600 text-white rounded-xl text-sm font-bold hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors shadow-sm">
                            Simpan Perubahan
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
