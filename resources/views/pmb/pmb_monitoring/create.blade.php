<x-portal-layout portalName="Pembibitan" pageTitle="Catat Perkembangan Bibit" :menuItems="$menuItems">
<div class="max-w-2xl">
    <div class="mb-5 flex items-center gap-3">
        <a href="{{ route('portal.pembibitan.monitoring.index') }}" 
           class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 transition-colors shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Catat Perkembangan Bibit</h2>
            <p class="text-xs text-slate-500">Catat kondisi awal atau perbarui ukuran pertumbuhan terbaru bibit (histori otomatis tersimpan)</p>
        </div>
    </div>

    @if(session('anomaly_warning'))
        <div class="mb-5 p-4 bg-red-50 border border-red-300 rounded-2xl text-red-900 text-xs space-y-1 shadow-sm">
            <div class="font-extrabold text-sm">Peringatan Deteksi Anomali Input</div>
            <p>{{ session('anomaly_warning') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-700 text-xs space-y-1">
            @foreach($errors->all() as $error)
                <p>&bull; {{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if($bibitList->isEmpty())
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-8 text-center space-y-3">
            <p class="text-sm font-bold text-slate-700">Belum ada bibit aktif untuk dicatat perkembangannya.</p>
            <a href="{{ route('portal.pembibitan.bibit.create') }}" class="inline-flex px-5 py-2.5 bg-green-600 text-white text-xs font-bold rounded-xl hover:bg-green-700 transition">
                + Tambah Data Bibit
            </a>
        </div>
    @else
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 sm:p-8">
            <form id="monitoringCreateForm" action="{{ route('portal.pembibitan.monitoring.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Pilih Bibit *</label>
                    <x-custom-dropdown 
                        name="bibit_id" 
                        id="bibit_id_select"
                        placeholder="-- Pilih Bibit --" 
                        :options="$bibitList" 
                        :value="old('bibit_id', request('bibit_id'))" 
                        searchable 
                        required 
                    />
                    @error('bibit_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                {{-- Info Catatan Terakhir Jika Bibit Sudah Pernah Dicatat --}}
                <div id="lastSnapshotBox" class="hidden p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-xl text-xs text-emerald-900">
                    <p class="font-bold">Catatan Pengukuran Terakhir:</p>
                    <p id="lastSnapshotText" class="mt-0.5 text-slate-700"></p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tinggi Bibit (cm)</label>
                        <input type="number" name="tinggi_cm" id="tinggiInput" value="{{ old('tinggi_cm') }}" step="0.01" min="0" max="500"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800" 
                               placeholder="Contoh: 20">
                        @error('tinggi_cm')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jumlah Daun (helai)</label>
                        <input type="number" name="jumlah_daun" id="daunInput" value="{{ old('jumlah_daun') }}" min="0" max="500"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800" 
                               placeholder="Contoh: 10">
                        @error('jumlah_daun')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kondisi Bibit *</label>
                        <x-custom-dropdown 
                            name="kondisi" 
                            :value="old('kondisi', 'sehat')" 
                            :options="[
                                'sehat' => 'Sehat (Baik)',
                                'kurang_sehat' => 'Kurang Sehat (Cukup)',
                                'kritis' => 'Kritis'
                            ]" 
                            required 
                        />
                        @error('kondisi')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div id="liveAnomalyAlert" class="hidden p-4 bg-red-50 border border-red-300 rounded-xl text-red-900 text-xs shadow-sm">
                    <p class="font-extrabold text-sm mb-1">Input Terlalu Jauh — Simpan Dinonaktifkan</p>
                    <p id="liveAnomalyText"></p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Pencatatan *</label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required 
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800">
                    @error('tanggal')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Keterangan</label>
                    <textarea name="catatan" rows="3" 
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm text-slate-800 resize-none" 
                              placeholder="Perkembangan daun baru, kondisi batang, dll...">{{ old('catatan') }}</textarea>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" id="submitBtn" class="flex-1 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition-colors shadow-sm">
                        Simpan Perkembangan Bibit
                    </button>
                    <a href="{{ route('portal.pembibitan.monitoring.index') }}" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl transition-colors">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    @endif
</div>

@if(!$bibitList->isEmpty())
@push('scripts')
<script>
(function() {
    const snapshots = @json($existingSnapshots ?? []);
    const bibitSelect = document.getElementById('bibit_id_select');
    const snapshotBox = document.getElementById('lastSnapshotBox');
    const snapshotText = document.getElementById('lastSnapshotText');
    const form = document.getElementById('monitoringCreateForm');
    const tinggiInput = document.getElementById('tinggiInput');
    const daunInput = document.getElementById('daunInput');
    const alertBox = document.getElementById('liveAnomalyAlert');
    const alertText = document.getElementById('liveAnomalyText');
    const submitBtn = document.getElementById('submitBtn');
    let prevT = null;
    let prevD = null;
    let hasAnomaly = false;

    function updateSnapshot() {
        const val = bibitSelect?.value;
        const snap = val ? snapshots[val] : null;
        if (snap) {
            prevT = snap.tinggi_cm;
            prevD = snap.jumlah_daun;
            const tLabel = snap.tinggi_cm !== null ? snap.tinggi_cm + ' cm' : '-';
            const dLabel = snap.jumlah_daun !== null ? snap.jumlah_daun + ' helai' : '-';
            snapshotText.textContent = `Tanggal ${snap.tanggal ?? '-'}: Tinggi ${tLabel}, Jumlah Daun ${dLabel}, Kondisi ${String(snap.kondisi ?? '-').replace('_', ' ')}.`;
            snapshotBox.classList.remove('hidden');
        } else {
            prevT = null;
            prevD = null;
            snapshotBox.classList.add('hidden');
        }
        checkLive();
    }

    function checkLive() {
        const msgs = [];
        const t = parseFloat(tinggiInput.value);
        if (prevT && !isNaN(t) && prevT > 0) {
            if ((t >= prevT * 2.0 && (t - prevT) >= 15) || (t - prevT) >= 50) {
                msgs.push(`Tinggi bibit melonjak terlalu jauh (${prevT} cm → ${t} cm).`);
            } else if (t < prevT * 0.65 && (prevT - t) >= 5) {
                msgs.push(`Tinggi bibit turun terlalu drastis (${prevT} cm → ${t} cm).`);
            }
        }
        const d = parseInt(daunInput.value, 10);
        if (prevD && !isNaN(d) && prevD > 0) {
            if ((d >= prevD * 2.5 && (d - prevD) >= 15) || (d - prevD) >= 50) {
                msgs.push(`Jumlah daun melonjak terlalu jauh (${prevD} → ${d} helai).`);
            } else if (d < prevD * 0.5 && (prevD - d) >= 5) {
                msgs.push(`Jumlah daun turun terlalu drastis (${prevD} → ${d} helai).`);
            }
        }

        hasAnomaly = msgs.length > 0;
        if (hasAnomaly) {
            alertText.textContent = msgs.join(' ') + ' Periksa dan perbaiki angka input (misal salah ketik 16 menjadi 160) agar tombol Simpan aktif kembali.';
            alertBox.classList.remove('hidden');
            submitBtn.disabled = true;
            submitBtn.classList.remove('bg-green-600', 'hover:bg-green-700');
            submitBtn.classList.add('bg-slate-400', 'opacity-60', 'cursor-not-allowed');
            submitBtn.textContent = 'Simpan Dinonaktifkan (Perbaiki Input)';
        } else {
            alertBox.classList.add('hidden');
            submitBtn.disabled = false;
            submitBtn.classList.remove('bg-slate-400', 'opacity-60', 'cursor-not-allowed');
            submitBtn.classList.add('bg-green-600', 'hover:bg-green-700');
            submitBtn.textContent = 'Simpan Perkembangan Bibit';
        }
    }

    bibitSelect?.addEventListener('change', updateSnapshot);
    tinggiInput?.addEventListener('input', checkLive);
    daunInput?.addEventListener('input', checkLive);
    form?.addEventListener('submit', function(e) {
        checkLive();
        if (hasAnomaly) e.preventDefault();
    });
    updateSnapshot();
})();
</script>
@endpush
@endif
</x-portal-layout>
