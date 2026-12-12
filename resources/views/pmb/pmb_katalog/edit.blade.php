<x-portal-layout portalName="Pembibitan" pageTitle="Edit Katalog Daun" :menuItems="$menuItems">
<div class="max-w-2xl">
    <div class="mb-5 flex items-center gap-3">
        <a href="{{ route('portal.pembibitan.katalog.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Edit Referensi Katalog Daun</h2>
            <p class="text-xs text-slate-500">Perbarui detail morfologi daun {{ $katalog->nama_varietas }}</p>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 sm:p-8">
        <form action="{{ route('portal.pembibitan.katalog.update', $katalog) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Varietas *</label>
                    <input type="text" name="nama_varietas" value="{{ old('nama_varietas', $katalog->nama_varietas) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kode Varietas</label>
                    <input type="text" name="kode_varietas" value="{{ old('kode_varietas', $katalog->kode_varietas) }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Bentuk Daun *</label>
                    <input type="text" name="bentuk_daun" value="{{ old('bentuk_daun', $katalog->bentuk_daun) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Ujung Daun *</label>
                    <input type="text" name="ujung_daun" value="{{ old('ujung_daun', $katalog->ujung_daun) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Pangkal Daun *</label>
                    <input type="text" name="pangkal_daun" value="{{ old('pangkal_daun', $katalog->pangkal_daun) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tepi Daun *</label>
                    <input type="text" name="tepi_daun" value="{{ old('tepi_daun', $katalog->tepi_daun) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Warna Daun *</label>
                    <input type="text" name="warna_daun" value="{{ old('warna_daun', $katalog->warna_daun) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Ukuran Rata-rata *</label>
                    <input type="text" name="ukuran_daun" value="{{ old('ukuran_daun', $katalog->ukuran_daun) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Ciri Khas Identifikasi *</label>
                <textarea name="ciri_khas" rows="3" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm resize-none">{{ old('ciri_khas', $katalog->ciri_khas) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Ganti Foto Daun (Opsional)</label>
                <input type="file" name="gambar_daun" accept="image/*" class="w-full text-xs text-slate-500">
            </div>
            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="flex-1 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition-colors">Perbarui Referensi</button>
                <a href="{{ route('portal.pembibitan.katalog.index') }}" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl transition-colors">Batal</a>
            </div>
        </form>
    </div>
</div>
</x-portal-layout>
