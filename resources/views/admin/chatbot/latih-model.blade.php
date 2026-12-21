<x-admin-layout>
    <x-slot name="header"><h2 class="font-bold text-xl text-agritech-primary-900 leading-tight">Latih Model Chatbot</h2></x-slot>
    <div class="py-6 space-y-5 max-w-7xl mx-auto px-1 sm:px-0">
        @if (session('success'))<div class="p-4 bg-agritech-primary-50 border border-agritech-primary-200 text-agritech-primary-800 rounded-2xl shadow-sm">{{ session('success') }}</div>@endif
        @if (session('warning'))<div class="p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-2xl shadow-sm">{{ session('warning') }}</div>@endif
        @if ($errors->any())<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl shadow-sm">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

        @if ($berjalan)
            <div class="p-5 bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl shadow-sm">
                <p class="font-semibold" id="latih-judul">{{ in_array($berjalan->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true) ? 'Aktivasi menunggu verifikasi…' : ($berjalan->latih_status === 'antre' ? 'Menunggu giliran di antrean…' : 'Model sedang dilatih…') }}</p>
                <p class="text-sm mt-1">Status: <span id="latih-status">{{ $berjalan->latih_status }}</span>
                   · <span id="latih-progres">{{ $berjalan->progres ?? 0 }}%</span>
                   · <span id="latih-tahap">{{ $berjalan->tahap ?? 'antre' }}</span>
                   · aktivasi: <span id="latih-aktivasi">{{ $berjalan->aktivasi_status ?? 'belum' }}</span></p>
                <div class="h-2.5 bg-amber-100 rounded-full mt-3 overflow-hidden"><div id="latih-bar" class="h-2.5 bg-gradient-to-r from-agritech-primary-500 to-agritech-primary-700 rounded-full transition-all duration-500" style="width: {{ $berjalan->progres ?? 0 }}%"></div></div>
                <p class="text-sm mt-1">Progres diperbarui otomatis dari layanan pelatihan Tencent tanpa memuat ulang halaman.</p>
                @if ($berjalan->status === 'antre' && $berjalan->created_at->diffInSeconds(now()) > 60)
                    <p class="text-sm mt-1 text-amber-800">Belum diproses lebih dari 1 menit. Pastikan worker antrean berjalan: <code>php artisan queue:work database --queue=chatbot --timeout=1000</code></p>
                @endif
            </div>
        @elseif ($status->perubahan > 0)
            <div class="p-5 bg-red-50 border border-red-200 text-red-800 rounded-2xl shadow-sm">
                <p class="font-semibold">{{ $status->perubahan }} perubahan data belum dilatih ke model.</p>
                <p class="text-sm mt-1">Pertanyaan atau intent yang ditambah/diubah baru dikenali chatbot setelah model dilatih. Tekan tombol di bawah.</p>
            </div>
        @else
            <div class="p-5 bg-agritech-primary-50 border border-agritech-primary-200 text-agritech-primary-900 rounded-2xl shadow-sm">
                <p class="font-semibold">Model sudah sesuai dengan data terbaru.</p>
                <p class="text-sm mt-1">Perubahan pada knowledge base tidak memerlukan pelatihan; langsung dipakai chatbot (±1 menit).</p>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-agritech-primary-100 shadow-sm p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4">
            <div class="text-sm text-slate-600 space-y-1">
                <p class="font-semibold text-agritech-primary-900 flex items-center gap-2"><span class="inline-block w-2.5 h-2.5 rounded-full bg-agritech-primary-500"></span>Model yang sedang dipakai</p>
                <p>Sumber: {{ $status->sumber_model ?? ($aktif ? 'kandidat' : 'impor model penelitian Dev2') }}
                   · hash <span class="break-all">{{ $status->hash_model_aktif ?? $dev2['hash'] }}</span></p>
                @if ($aktif)
                    <p>Dilatih {{ $aktif->selesai_at?->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                        · {{ $aktif->jumlah_latih }} pertanyaan latih + {{ $aktif->jumlah_ood }} contoh di luar domain
                        · F1 validasi pengembangan {{ number_format((float) $aktif->f1_baru, 4) }}</p>
                @else
                    <p>Model penelitian Dev2 beku yang terpasang di layanan produksi (bukan hasil pelatihan panel).</p>
                @endif
                <p class="text-xs text-slate-500">Pelatihan memakai seluruh pertanyaan di dataset{{ $status->latihHanyaValid() ? ' berstatus tervalidasi' : '' }}. Data validasi dan uji tetap, supaya hasil antar pelatihan dapat dibandingkan.</p>
            </div>
            <form method="POST" action="{{ route('admin.latih-model.store') }}"
                  data-confirm="Latih model sekarang? Model lama tetap dipakai sampai model baru lolos pemeriksaan mutu.">
                @csrf
                <button type="submit" @disabled($berjalan)
                        class="px-5 py-2.5 rounded-xl font-semibold text-sm text-white {{ $berjalan ? 'bg-slate-400 cursor-not-allowed' : ($status->perubahan > 0 ? 'bg-red-600 hover:bg-red-700 shadow-sm' : 'bg-agritech-primary-600 hover:bg-agritech-primary-700 shadow-sm') }}">
                    {{ $berjalan ? 'Sedang diproses…' : 'Latih Model Sekarang' }}
                </button>
            </form>
        </div>


        {{-- Tahap 4: ringkasan dataset, model aktif, Dev2, kandidat, snapshot --}}
        <div class="grid md:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-sm space-y-1.5">
                <p class="font-semibold text-agritech-primary-900 border-b border-agritech-primary-100 pb-2 mb-2">Dataset panel</p>
                <p>Total {{ $ringkasan['total'] }} · efektif {{ $ringkasan['efektif'] }}
                   ({{ $ringkasan['in_domain'] }} in-domain + {{ $ringkasan['ood'] }} OOD)</p>
                <p>Tersisih cocok evaluasi resmi: {{ $ringkasan['tersisih'] }} · kelompok CV in-domain: {{ $ringkasan['jumlah_kelompok'] ?? '–' }}</p>
                <p class="text-xs text-slate-500 break-all">Sidik {{ $ringkasan['sidik'] }}</p>
                @foreach ($ringkasan['distribusi'] as $intent => $n)
                    <p class="flex justify-between items-center py-0.5"><span class="inline-flex px-2 py-0.5 rounded-full bg-agritech-primary-50 text-agritech-primary-800 text-xs font-medium">{{ $intent }}</span><span class="font-semibold tabular-nums text-right">{{ $n }}</span></p>
                @endforeach
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-sm space-y-1.5">
                <p class="font-semibold text-agritech-primary-900 border-b border-agritech-primary-100 pb-2 mb-2">Model aktif</p>
                <p class="break-all">{{ $status->hash_model_aktif ?? 'belum tercatat di panel' }}</p>
                <p>Sumber: {{ $status->sumber_model ?? '–' }} · F1 macro aktif:
                   {{ $status->f1_aktif !== null ? number_format((float) $status->f1_aktif, 4) : '–' }}</p>
                <p>Kelas aktif: {{ $kelasAktif ? count($kelasAktif).' kelas ('.implode(', ', $kelasAktif).')' : 'belum tercatat' }}</p>
                <p>Pembanding gerbang aktivasi:
                   @if ($pembanding) F1 macro {{ number_format($pembanding['f1'], 4) }} ({{ $pembanding['sumber'] }},
                   toleransi turun {{ number_format($status->toleransiF1(), 2) }})
                   @else <span class="text-red-700 font-semibold">tidak tersedia — aktivasi akan ditolak</span> @endif</p>
                <p class="font-semibold text-agritech-primary-900 pt-3 mt-1 border-t border-slate-100">Model penelitian Dev2 (beku)</p>
                <p class="break-all text-xs">{{ $dev2['hash'] }}</p>
                <p>{{ $dev2['jumlah'] }} pertanyaan · sidik <span class="break-all text-xs">{{ $dev2['sidik'] }}</span></p>
                <p>Baseline Dev2: F1 macro {{ number_format((float) $dev2['f1'], 4) }} validasi pengembangan 309 baris, {{ count($dev2['kelas']) }} kelas.</p>
                <form method="POST" action="{{ route('admin.latih-model.pulihkan') }}"
                      data-confirm="Pulihkan model Dev2 arsip ke layanan produksi?">
                    @csrf <input type="hidden" name="sumber" value="dev2-arsip">
                    <button class="mt-2 px-4 py-2 rounded-xl bg-slate-700 hover:bg-slate-800 text-white text-sm font-semibold shadow-sm">Pulihkan Model Dev2</button>
                </form>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-sm space-y-2">
                <p class="font-semibold text-agritech-primary-900 border-b border-agritech-primary-100 pb-2 mb-2">Uji Model Kandidat (5002 internal)</p>
                <form method="POST" action="{{ route('admin.latih-model.uji') }}" class="space-y-2">
                    @csrf
                    <select name="run_id" required class="w-full border border-slate-300 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-agritech-primary-500 focus:border-agritech-primary-500">
                        <option value="">— pilih kandidat dari riwayat —</option>
                        @foreach ($riwayat->where('latih_status', 'berhasil') as $k)
                            <option value="{{ $k->run_id }}" @selected(($hasilUji['run_id'] ?? '') === $k->run_id)>
                                {{ $k->run_id }} · F1 {{ $k->f1_baru !== null ? number_format((float) $k->f1_baru, 4) : '–' }} · {{ substr((string) $k->hash_model, 0, 16) }}…
                            </option>
                        @endforeach
                    </select>
                    <input name="pertanyaan" maxlength="300" required placeholder="Pertanyaan uji…"
                           class="w-full border border-slate-300 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-agritech-primary-500 focus:border-agritech-primary-500">
                    <button class="px-4 py-2 rounded-xl bg-agritech-secondary-600 hover:bg-agritech-secondary-700 text-white font-semibold shadow-sm">Uji Model Kandidat</button>
                </form>
                @if ($hasilUji)
                    <div class="text-sm bg-slate-50 rounded-xl p-3 space-y-1">
                        <p>{{ $hasilUji['jawaban'] ?? '–' }}</p>
                        <p class="text-xs text-slate-500">run {{ $hasilUji['run_id'] ?? '–' }} · hash {{ substr((string) ($hasilUji['hash_model'] ?? ''), 0, 16) }}…
                           · intent {{ $hasilUji['intent'] ?? 'fallback' }} · confidence {{ isset($hasilUji['confidence']) ? number_format((float) $hasilUji['confidence'], 4) : '–' }}
                           · sumber {{ $hasilUji['sumber'] ?? '–' }}</p>
                        <details><summary class="text-xs text-agritech-primary-700 cursor-pointer">JSON mentah</summary>
                        <pre class="text-xs overflow-x-auto">{{ json_encode($hasilUji, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details>
                    </div>
                @endif
                <p class="font-semibold text-agritech-primary-900 pt-3 mt-1 border-t border-slate-100">Snapshot pra-demo</p>
                <form method="POST" action="{{ route('admin.latih-model.snapshot') }}" class="flex gap-2">
                    @csrf <input name="nama" required maxlength="100" placeholder="Nama snapshot"
                           class="flex-1 min-w-0 border border-slate-300 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-agritech-primary-500 focus:border-agritech-primary-500">
                    <button class="px-4 py-2 rounded-xl bg-slate-700 hover:bg-slate-800 text-white font-semibold shadow-sm shrink-0">Buat</button>
                </form>
                @foreach ($snapshot as $snap)
                    <form method="POST" action="{{ route('admin.latih-model.snapshot-pulihkan', $snap) }}"
                          data-confirm="Pulihkan snapshot ini? Perubahan sah pengguna lain dipertahankan.">
                        @csrf <button class="text-agritech-primary-700 underline hover:text-agritech-primary-800">{{ $snap->nama }} — pulihkan{{ ($snap->sesi_status ?? '') === 'aktif' ? ' (sesi demo aktif)' : '' }}</button>
                    </form>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <p class="px-5 pt-5 font-semibold text-agritech-primary-900">Riwayat pelatihan</p>
            <table class="w-full text-sm mt-2">
                <thead class="bg-agritech-primary-50 text-agritech-primary-900 text-left"><tr>
                    <th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Data</th>
                    <th class="px-4 py-3">F1 uji (baru / lama)</th><th class="px-4 py-3">Aktivasi</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($riwayat as $r)
                    @php
                        $warna = ['selesai' => 'bg-agritech-primary-100 text-agritech-primary-800', 'ditolak' => 'bg-amber-100 text-amber-800', 'gagal' => 'bg-red-100 text-red-700'][$r->status] ?? 'bg-slate-100 text-slate-700';
                    @endphp
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $r->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold px-2.5 py-1 rounded-full whitespace-nowrap {{ $warna }}">{{ $r->status }}{{ $r->aktif ? ' · aktif' : '' }}</span></td>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums text-right">{{ $r->jumlah_latih ?? '–' }} + {{ $r->jumlah_ood ?? '–' }}{{ $r->jumlah_dilewati ? ' (−'.$r->jumlah_dilewati.' sama dgn data uji)' : '' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums text-right">{{ $r->f1_baru !== null ? number_format((float) $r->f1_baru, 4) : '–' }} / {{ $r->f1_lama !== null ? number_format((float) $r->f1_lama, 4) : '–' }}</td>
                        <td class="px-4 py-3">{{ $r->aktivasi_status ?? 'belum' }}@if($r->progres) · {{ $r->progres }}% {{ $r->tahap }}@endif</td>
                    <td class="px-4 py-3 text-slate-600 max-w-md">{{ $r->pesan }}
                        @isset($penilaian[$r->id])
                            @if (! $penilaian[$r->id]['boleh'] && ! $r->aktif)
                                <span class="block text-amber-800">{{ $penilaian[$r->id]['alasan'] }}</span>
                            @endif
                        @endisset
                        @php $ev = $r->metrik_json['validasi_pengembangan'] ?? null; @endphp
                        @if ($ev)
                            <span class="block text-xs text-slate-500">Validasi pengembangan {{ $ev['n'] ?? '' }} baris:
                                accuracy {{ number_format($ev['accuracy'] ?? 0, 4) }} ·
                                precision {{ number_format($ev['precision_macro'] ?? 0, 4) }} ·
                                recall {{ number_format($ev['recall_macro'] ?? 0, 4) }} ·
                                F1 macro {{ number_format($ev['f1_macro'] ?? 0, 4) }}</span>
                            @if (! empty($ev['confusion_matrix']['matrix']))
                                <details><summary class="text-xs text-agritech-primary-700 cursor-pointer">Confusion matrix</summary>
                                <pre class="text-[10px] overflow-x-auto">{{ collect($ev['confusion_matrix']['matrix'])->map(fn ($row) => implode(',', $row))->implode("\n") }}</pre>
                                <p class="text-[10px] text-slate-400">label: {{ implode(', ', $ev['confusion_matrix']['labels'] ?? []) }}</p></details>
                            @endif
                        @endif</td>
                    <td class="px-4 py-3 space-y-2">
                        @if (in_array($r->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true))
                            <form method="POST" action="{{ route('admin.latih-model.rekonsiliasi', $r) }}">
                                @csrf <button class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">Rekonsiliasi Status</button>
                            </form>
                        @elseif(($r->latih_status ?? '') === 'berhasil' && ! $r->aktif)
                            @if (($penilaian[$r->id]['boleh'] ?? false))
                                <form method="POST" action="{{ route('admin.latih-model.aktifkan', $r) }}"
                                      data-confirm="Aktifkan model kandidat ini ke produksi? Backup dan rollback otomatis disiapkan.">
                                    @csrf <button class="px-3 py-1.5 rounded-lg bg-agritech-primary-600 hover:bg-agritech-primary-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">Aktifkan Model</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-500">Aktivasi dilarang gerbang mutu/kelas (lihat keterangan). Uji kandidat tetap boleh.</span>
                            @endif
                        @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada pelatihan dari panel ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($berjalan)
        <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            var url = @json(route('admin.latih-model.status', $berjalan));
            var INTERVAL = 3000, BATAS = 5 * 60 * 1000; // polling maks 5 menit
            var mulai = Date.now(), berjalan = false, timer = null, kontrol = null;
            function set(id, v) { var e = document.getElementById(id); if (e) e.textContent = v; }
            function berhenti(pesan) {
                if (timer) clearInterval(timer);
                if (kontrol) kontrol.abort();
                if (pesan) set('latih-judul', pesan);
            }
            function poll() {
                // Batas keseluruhan diperiksa SEBELUM guard anti-tumpuk:
                // fetch yang menggantung tidak boleh menahan timeout.
                var sisa = BATAS - (Date.now() - mulai);
                if (sisa <= 0) {
                    // Status jujur: belum pasti; tombol rekonsiliasi manual
                    // di tabel riwayat tetap tersedia untuk admin.
                    berhenti('Status belum pasti setelah 5 menit — gunakan tombol Rekonsiliasi pada riwayat di bawah.');
                    return;
                }
                if (berjalan) return; // cegah permintaan polling bertumpuk
                berjalan = true;
                kontrol = new AbortController();
                // Setiap permintaan dibatasi AbortController: maks 15 detik
                // dan tidak pernah melewati batas keseluruhan 5 menit.
                var batasPermintaan = setTimeout(function () { kontrol.abort(); },
                                                 Math.min(15000, sisa));
                fetch(url, {headers: {'Accept': 'application/json'},
                            signal: kontrol.signal})
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        set('latih-status', d.latih_status);
                        set('latih-progres', (d.progres || 0) + '%');
                        set('latih-tahap', d.tahap || d.latih_status);
                        set('latih-aktivasi', d.aktivasi_status || 'belum');
                        var bar = document.getElementById('latih-bar');
                        if (bar) bar.style.width = (d.progres || 0) + '%';
                        if (d.selesai) { berhenti(); location.reload(); }
                    })
                    .catch(function () { /* coba lagi pada interval berikutnya */ })
                    .finally(function () {
                        clearTimeout(batasPermintaan);
                        berjalan = false;
                    });
            }
            timer = setInterval(poll, INTERVAL);
            poll();
        })();
        </script>
    @endif
</x-admin-layout>
