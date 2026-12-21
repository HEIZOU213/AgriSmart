<x-portal-layout portalName="Manajemen Kebun" pageTitle="Edit Biaya" :menuItems="$menuItems">
<div class="max-w-2xl">
    <div class="mb-5 flex items-center gap-3">
        <a href="{{ route('portal.manajemen.biaya.index') }}"
           class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 transition-colors shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Edit Biaya Operasional</h2>
            <p class="text-xs text-slate-500">Perbarui catatan pengeluaran biaya operasional kebun</p>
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
        <form action="{{ route('portal.manajemen.biaya.update', $biaya) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Lahan Terkait (Opsional)</label>
                <x-custom-dropdown
                    name="lahan_id"
                    placeholder="-- Umum / Semua Lahan --"
                    :options="$lahanList"
                    :value="old('lahan_id', $biaya->lahan_id)"
                    searchable
                />
                @error('lahan_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kategori Biaya *</label>
                    <input type="text" name="kategori_biaya" list="kategori_biaya_list" value="{{ old('kategori_biaya', $biaya->kategori_biaya ?: $biaya->jenis_biaya) }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800"
                           placeholder="Pupuk & Nutrisi, Tenaga Kerja, dll">
                    <datalist id="kategori_biaya_list">
                        @foreach($kategoriBiayaList ?? [] as $kb)
                            <option value="{{ $kb }}"></option>
                        @endforeach
                    </datalist>
                    @error('kategori_biaya')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Rincian / Jenis Biaya</label>
                    <input type="text" name="jenis_biaya" value="{{ old('jenis_biaya', $biaya->jenis_biaya) }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800"
                           placeholder="Contoh: Upah Tenaga Kerja, Pembelian Pupuk NPK">
                    @error('jenis_biaya')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jumlah Biaya (Rp) *</label>
                    <input type="number" name="jumlah" value="{{ old('jumlah', $biaya->jumlah) }}" min="0" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800">
                    @error('jumlah')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Pengeluaran *</label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', $biaya->tanggal ? $biaya->tanggal->format('Y-m-d') : '') }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800">
                    @error('tanggal')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Catatan</label>
                <textarea name="catatan" rows="3"
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm text-slate-800 resize-none"
                          placeholder="Keterangan toko, nomor kuitansi, atau rincian tambahan...">{{ old('catatan', $biaya->catatan) }}</textarea>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="flex-1 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition-colors shadow-sm">
                    Perbarui Biaya
                </button>
                <a href="{{ route('portal.manajemen.biaya.index') }}" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl transition-colors">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
</x-portal-layout>
