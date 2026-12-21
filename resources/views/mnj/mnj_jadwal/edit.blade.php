<x-portal-layout portalName="Manajemen Kebun" pageTitle="Edit Jadwal Tanam & Panen" :menuItems="$menuItems">
<div class="max-w-2xl">
    <div class="mb-5 flex items-center gap-3">
        <a href="{{ route('portal.manajemen.jadwal.index') }}"
           class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 transition-colors shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Edit Jadwal Tanam &amp; Panen</h2>
            <p class="text-xs text-slate-500">Perbarui rincian varietas, tanggal tanam, tanggal panen, dan status kegiatan</p>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-5 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-700 text-xs space-y-1">
            @foreach($errors->all() as $error)
                <p>&bull; {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 sm:p-8">
        <form action="{{ route('portal.manajemen.jadwal.update', $jadwal) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Pilih Lahan (Opsional)</label>
                <x-custom-dropdown
                    name="lahan_id"
                    placeholder="-- Umum / Semua Lahan --"
                    :options="$lahanList"
                    :value="old('lahan_id', $jadwal->lahan_id)"
                    searchable
                />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Varietas Durian</label>
                    <input type="text" name="varietas_durian" list="varietas_jadwal_options" value="{{ old('varietas_durian', $jadwal->varietas_durian) }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800"
                           placeholder="Contoh: Musang King (D197)">
                    <datalist id="varietas_jadwal_options">
                        @foreach($varietasList ?? [] as $v)
                            <option value="{{ $v }}"></option>
                        @endforeach
                    </datalist>
                    @error('varietas_durian')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jenis Aktivitas</label>
                    <input type="text" name="jenis_aktivitas" value="{{ old('jenis_aktivitas', $jadwal->jenis_aktivitas) }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800"
                           placeholder="Contoh: Pembersihan gulma, Pemupukan">
                    @error('jenis_aktivitas')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Tanam</label>
                    <input type="date" name="tanggal_tanam" value="{{ old('tanggal_tanam', $jadwal->tanggal_tanam ? $jadwal->tanggal_tanam->format('Y-m-d') : '') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800">
                    @error('tanggal_tanam')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Panen (Estimasi)</label>
                    <input type="date" name="tanggal_panen" value="{{ old('tanggal_panen', $jadwal->tanggal_panen ? $jadwal->tanggal_panen->format('Y-m-d') : '') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800">
                    @error('tanggal_panen')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Pelaksanaan</label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', $jadwal->tanggal ? $jadwal->tanggal->format('Y-m-d') : '') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800">
                    @error('tanggal')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Status *</label>
                    <x-custom-dropdown
                        name="status"
                        :value="old('status', $jadwal->status)"
                        :options="[
                            'pending' => 'Pending (Belum Terlaksana)',
                            'selesai' => 'Selesai',
                            'batal' => 'Batal'
                        ]"
                        required
                    />
                    @error('status')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Catatan</label>
                <textarea name="catatan" rows="3"
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm text-slate-800 resize-none"
                          placeholder="Catatan kebutuhan tenaga kerja, peralatan, dll...">{{ old('catatan', $jadwal->catatan) }}</textarea>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="flex-1 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition-colors shadow-sm">
                    Perbarui Jadwal
                </button>
                <a href="{{ route('portal.manajemen.jadwal.index') }}" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl transition-colors">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
</x-portal-layout>
