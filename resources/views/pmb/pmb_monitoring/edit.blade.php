<x-portal-layout portalName="Pembibitan" pageTitle="Update Kondisi Pertumbuhan" :menuItems="$menuItems">
<div class="max-w-2xl">
    <div class="mb-5 flex items-center gap-3">
        <a href="{{ route('portal.pembibitan.monitoring.index') }}" 
           class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 transition-colors shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Update / Koreksi Kondisi Pertumbuhan</h2>
            <p class="text-xs text-slate-500">Memperbarui nilai kondisi bibit akan menimpa kondisi terkini sekaligus mencatat histori sebelum & sesudah di Audit Trail</p>
        </div>
    </div>

    @if(session('info'))
        <div class="mb-5 p-4 bg-blue-50 border border-blue-200 rounded-2xl text-blue-800 text-xs font-medium">
            {{ session('info') }}
        </div>
    @endif

    @if(session('anomaly_warning'))
        <div class="mb-5 p-4 bg-amber-50 border border-amber-300 rounded-2xl text-amber-900 text-xs space-y-2 shadow-sm">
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

    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 sm:p-8">
        <form id="monitoringEditForm" action="{{ route('portal.pembibitan.monitoring.update', $monitoring) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="bibit_id" value="{{ $monitoring->bibit_id }}">

            <div class="p-4 bg-emerald-50/70 border border-emerald-200 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider block">Bibit yang Diperbarui</span>
                    <span class="font-mono font-bold text-slate-800">{{ $monitoring->bibit->kode_bibit ?? '-' }}</span>
                    <span class="text-sm font-bold text-emerald-900 ml-1">{{ $monitoring->bibit->nama_varietas ?? '-' }}</span>
                </div>
                <div class="text-xs text-slate-600">
                    Kondisi sebelumnya ({{ $monitoring->tanggal?->format('d M Y') ?? '-' }}):
                    <strong>{{ $monitoring->tinggi_cm ?? '-' }} cm</strong>,
                    <strong>{{ $monitoring->jumlah_daun ?? '-' }} daun</strong>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tinggi Bibit (cm)</label>
                    <input type="number" name="tinggi_cm" id="tinggiInput" value="{{ old('tinggi_cm', $monitoring->tinggi_cm) }}" step="0.01" min="0" max="500" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800">
                    @error('tinggi_cm')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jumlah Daun (helai)</label>
                    <input type="number" name="jumlah_daun" id="daunInput" value="{{ old('jumlah_daun', $monitoring->jumlah_daun) }}" min="0" max="500" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none text-sm font-semibold text-slate-800">
                    @error('jumlah_daun')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kondisi Bibit *</label>
                    <x-custom-dropdown 
                        name="kondisi" 
                        :value="old('kondisi', $monitoring->kondisi)" 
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
                <p class="font-extrabold text-sm mb-1 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Input Terlalu Jauh — Simpan Dinonaktifkan
                </p>
                <p id="liveAnomalyText"></p>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Pencatatan *</label>
                <input type="date" name="tanggal" value="{{ old('tanggal', $monitoring->tanggal ? $monitoring->tanggal->format('Y-m-d') : '') }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-400 outline-none text-sm font-semibold">
                <p class="text-[11px] text-slate-400 mt-1">Gunakan tanggal baru untuk mencatat pertumbuhan baru, atau tanggal yang sama untuk mengoreksi kesalahan input.</p>
                @error('tanggal')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Keterangan</label>
                <textarea name="catatan" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-green-400 outline-none text-sm resize-none">{{ old('catatan', $monitoring->catatan) }}</textarea>
            </div>
            <div class="flex items-center gap-3 pt-2">
                <button type="submit" id="submitBtn" class="flex-1 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition-colors">Simpan Pembaruan Kondisi</button>
                <a href="{{ route('portal.pembibitan.monitoring.index') }}" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl transition-colors">Batal</a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    const prevT = {{ $monitoring->tinggi_cm !== null ? (float) $monitoring->tinggi_cm : 'null' }};
    const prevD = {{ $monitoring->jumlah_daun !== null ? (int) $monitoring->jumlah_daun : 'null' }};
    const form = document.getElementById('monitoringEditForm');
    const tinggiInput = document.getElementById('tinggiInput');
    const daunInput = document.getElementById('daunInput');
    const alertBox = document.getElementById('liveAnomalyAlert');
    const alertText = document.getElementById('liveAnomalyText');
    const submitBtn = document.getElementById('submitBtn');
    let hasAnomaly = false;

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
            submitBtn.textContent = 'Simpan Pembaruan Kondisi';
        }
    }

    form?.addEventListener('submit', function(e) {
        checkLive();
        if (hasAnomaly) {
            e.preventDefault();
        }
    });

    tinggiInput?.addEventListener('input', checkLive);
    daunInput?.addEventListener('input', checkLive);
    checkLive();
})();
</script>
@endpush
</x-portal-layout>
