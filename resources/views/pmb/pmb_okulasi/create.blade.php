<x-portal-layout portalName="Pembibitan" pageTitle="Catat Hasil Okulasi" :menuItems="$menuItems">
<div class="max-w-2xl">
    <div class="mb-5 flex items-center gap-3">
        <a href="{{ route('portal.pembibitan.okulasi.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Catat Hasil Okulasi</h2>
            <p class="text-xs text-slate-500">Rekam data batang bawah, batang atas (entres), dan status keberhasilan okulasi</p>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-5 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-700 text-xs space-y-1">
            @foreach($errors->all() as $error)<p>&bull; {{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 sm:p-8">
        <form action="{{ route('portal.pembibitan.okulasi.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Pilih Bibit *</label>
                <x-custom-dropdown name="bibit_id" placeholder="-- Pilih Bibit --" :options="$bibitList" :value="old('bibit_id', request('bibit_id'))" searchable required />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Okulasi *</label>
                    <input type="date" name="tanggal_okulasi" value="{{ old('tanggal_okulasi', date('Y-m-d')) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Status Okulasi *</label>
                    <x-custom-dropdown name="status_okulasi" :value="old('status_okulasi', 'proses')" :options="['proses' => 'Proses', 'berhasil' => 'Berhasil', 'gagal' => 'Gagal']" required />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Batang Bawah (Rootstock) *</label>
                    <input type="text" name="batang_bawah" value="{{ old('batang_bawah') }}" required placeholder="Contoh: Durian Lokal Bengkalis" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Batang Atas (Entres) *</label>
                    <input type="text" name="batang_atas" value="{{ old('batang_atas') }}" required placeholder="Contoh: Entres Musang King D197" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold text-slate-800">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Keterangan</label>
                <textarea name="keterangan" rows="3" placeholder="Kondisi sambungan, tunas mata tempel, dll..." class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm text-slate-800 resize-none">{{ old('keterangan') }}</textarea>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="flex-1 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition-colors shadow-sm">Simpan Hasil Okulasi</button>
                <a href="{{ route('portal.pembibitan.okulasi.index') }}" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl transition-colors">Batal</a>
            </div>
        </form>
    </div>
</div>
</x-portal-layout>
