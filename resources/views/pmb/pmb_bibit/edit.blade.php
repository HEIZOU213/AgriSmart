<x-portal-layout portalName="Pembibitan" pageTitle="Edit Bibit" :menuItems="$menuItems">
<div class="max-w-2xl">
    <div class="mb-5 flex items-center gap-3">
        <a href="{{ route('portal.pembibitan.bibit.index') }}" 
           class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 transition-colors shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Edit Data Bibit</h2>
            <p class="text-xs text-slate-500">Perbarui rincian identitas dan perkembangan bibit durian</p>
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
        <form action="{{ route('portal.pembibitan.bibit.update', $bibit) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf 
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kode Bibit *</label>
                    <input type="text" name="kode_bibit" value="{{ old('kode_bibit', $bibit->kode_bibit) }}" required 
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold text-slate-800">
                    @error('kode_bibit')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Varietas *</label>
                    @php
                        $vOpts = [];
                        foreach(($varietasList ?? []) as $v) { $vOpts[$v] = $v; }
                        if (!empty($bibit->nama_varietas) && !isset($vOpts[$bibit->nama_varietas])) {
                            $vOpts[$bibit->nama_varietas] = $bibit->nama_varietas;
                        }
                        $vOpts['__custom__'] = 'Tulis Varietas Lain...';
                    @endphp
                    <x-custom-dropdown 
                        name="nama_varietas" 
                        id="varietas_select" 
                        placeholder="-- Pilih Varietas Durian --" 
                        :options="$vOpts" 
                        :value="old('nama_varietas', $bibit->nama_varietas)" 
                        searchable 
                        customWrapId="varietas_custom_wrap" 
                        customInputId="varietas_custom_input" 
                        required 
                    />
                    <div id="varietas_custom_wrap" class="mt-2 hidden">
                        <input type="text" name="nama_varietas_custom" id="varietas_custom_input" 
                               class="w-full px-4 py-2 rounded-xl border border-emerald-300 focus:border-green-500 outline-none text-sm text-slate-800" 
                               placeholder="Ketik varietas baru...">
                    </div>
                    @error('nama_varietas')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Asal Benih / Metode Perbanyakan</label>
                    @php
                        $abOpts = [];
                        foreach(($asalBenihList ?? []) as $ab) { $abOpts[$ab] = $ab; }
                        if (!empty($bibit->asal_benih) && !isset($abOpts[$bibit->asal_benih])) {
                            $abOpts[$bibit->asal_benih] = $bibit->asal_benih;
                        }
                        $abOpts['__custom__'] = 'Tulis Asal Benih Lain...';
                    @endphp
                    <x-custom-dropdown 
                        name="asal_benih" 
                        id="asal_benih_select" 
                        placeholder="-- Pilih Asal / Metode Benih (Opsional) --" 
                        :options="$abOpts" 
                        :value="old('asal_benih', $bibit->asal_benih)" 
                        searchable 
                        customWrapId="asal_custom_wrap" 
                        customInputId="asal_custom_input" 
                    />
                    <div id="asal_custom_wrap" class="mt-2 hidden">
                        <input type="text" name="asal_benih_custom" id="asal_custom_input" 
                               class="w-full px-4 py-2 rounded-xl border border-emerald-300 focus:border-green-500 outline-none text-sm text-slate-800" 
                               placeholder="Ketik asal benih...">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jumlah Bibit *</label>
                    @if(($bibit->jumlah ?: 1) <= 1)
                        <input type="number" name="jumlah" value="1" min="1" max="1" readonly required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-500 cursor-not-allowed outline-none text-sm font-semibold">
                        <p class="text-[11px] text-slate-400 mt-1">1 bibit per kode tag agar pemantauan pertumbuhan akurat.</p>
                    @else
                        <input type="number" name="jumlah" value="{{ old('jumlah', $bibit->jumlah) }}" min="1" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold text-slate-800">
                    @endif
                    @error('jumlah')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Status Siklus *</label>
                    <x-custom-dropdown 
                        name="status" 
                        :value="old('status', $bibit->status)" 
                        :options="[
                            'aktif' => 'Aktif',
                            'perawatan' => 'Perawatan',
                            'siap_tanam' => 'Siap Tanam',
                            'mati' => 'Mati'
                        ]" 
                        required 
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kondisi Kesehatan *</label>
                    <x-custom-dropdown 
                        name="kondisi" 
                        :value="old('kondisi', $bibit->kondisi)" 
                        :options="[
                            'sehat' => 'Sehat',
                            'kurang_sehat' => 'Kurang Sehat',
                            'kritis' => 'Kritis'
                        ]" 
                        required 
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Semai</label>
                    <input type="date" name="tanggal_semai" value="{{ old('tanggal_semai', $bibit->tanggal_semai ? $bibit->tanggal_semai->format('Y-m-d') : '') }}" 
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold text-slate-800">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Foto Bibit (Opsional)</label>
                @if($bibit->foto_bibit)
                    <div class="mb-2.5 flex items-center gap-3 p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                        <img src="{{ asset('storage/' . $bibit->foto_bibit) }}" alt="{{ $bibit->kode_bibit }}" class="w-16 h-16 rounded-lg object-cover border border-slate-200">
                        <span class="text-xs text-slate-500">Foto saat ini. Unggah foto baru jika ingin mengganti.</span>
                    </div>
                @endif
                <input type="file" name="foto_bibit" accept="image/jpeg,image/png,image/jpg,image/webp"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-xs text-slate-700 bg-slate-50 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-green-100 file:text-green-700 hover:file:bg-green-200">
                @error('foto_bibit')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Catatan</label>
                <textarea name="catatan" rows="3" 
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm text-slate-800 resize-none" 
                          placeholder="Catatan tambahan...">{{ old('catatan', $bibit->catatan) }}</textarea>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="flex-1 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition-colors shadow-sm">
                    Perbarui Data Bibit
                </button>
                <a href="{{ route('portal.pembibitan.bibit.index') }}" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl transition-colors">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
function toggleCustomField(select, wrapId, inputId) {
    const wrap = document.getElementById(wrapId);
    const input = document.getElementById(inputId);
    if (select.value === '__custom__') {
        wrap.classList.remove('hidden');
        input.focus();
        input.required = true;
    } else {
        wrap.classList.add('hidden');
        input.required = false;
    }
}

document.querySelector('form').addEventListener('submit', function(e) {
    const vSel = document.getElementById('varietas_select');
    const vInp = document.getElementById('varietas_custom_input');
    if (vSel.value === '__custom__' && vInp.value.trim() !== '') {
        vSel.options[vSel.selectedIndex].value = vInp.value.trim();
    }

    const abSel = document.getElementById('asal_benih_select');
    const abInp = document.getElementById('asal_custom_input');
    if (abSel.value === '__custom__' && abInp.value.trim() !== '') {
        abSel.options[abSel.selectedIndex].value = abInp.value.trim();
    }
});
</script>
</x-portal-layout>
