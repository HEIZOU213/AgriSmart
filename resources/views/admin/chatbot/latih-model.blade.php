<x-admin-layout>
    <x-slot name="header"><h2 class="font-bold text-xl text-slate-900 leading-tight">Latih Model Chatbot</h2></x-slot>
    <div class="py-6 space-y-6">
        @if (session('success'))<div class="p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl">{{ session('success') }}</div>@endif
        @if (session('warning'))<div class="p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl">{{ session('warning') }}</div>@endif
        @if ($errors->any())<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

        @if ($berjalan)
            <div class="p-4 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl">
                <p class="font-semibold">{{ $berjalan->status === 'antre' ? 'Menunggu giliran di antrean…' : 'Model sedang dilatih…' }}</p>
                <p class="text-sm mt-1">Biasanya selesai dalam hitungan detik sampai beberapa menit, tergantung jumlah data. Halaman ini diperbarui otomatis.</p>
                @if ($berjalan->status === 'antre' && $berjalan->created_at->diffInSeconds(now()) > 60)
                    <p class="text-sm mt-1 text-amber-800">Belum diproses lebih dari 1 menit. Pastikan worker antrean berjalan: <code>php artisan queue:work database --queue=chatbot --timeout=1000</code></p>
                @endif
            </div>
        @elseif ($status->perubahan > 0)
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl">
                <p class="font-semibold">{{ $status->perubahan }} perubahan data belum dilatih ke model.</p>
                <p class="text-sm mt-1">Pertanyaan atau intent yang ditambah/diubah baru dikenali chatbot setelah model dilatih. Tekan tombol di bawah.</p>
            </div>
        @else
            <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-xl">
                <p class="font-semibold">Model sudah sesuai dengan data terbaru.</p>
                <p class="text-sm mt-1">Perubahan pada knowledge base tidak memerlukan pelatihan; langsung dipakai chatbot (±1 menit).</p>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-sm text-slate-600 space-y-1">
                <p class="font-semibold text-slate-900">Model yang sedang dipakai</p>
                @if ($aktif)
                    <p>Dilatih {{ $aktif->selesai_at?->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                        · {{ $aktif->jumlah_latih }} pertanyaan latih + {{ $aktif->jumlah_ood }} contoh di luar domain
                        · F1 uji {{ number_format((float) $aktif->f1_baru, 4) }}</p>
                @else
                    <p>Model bawaan dari repositori (belum pernah dilatih dari panel ini).</p>
                @endif
                <p class="text-xs text-slate-500">Pelatihan memakai seluruh pertanyaan di dataset{{ $status->latihHanyaValid() ? ' berstatus tervalidasi' : '' }}. Data validasi dan uji tetap, supaya hasil antar pelatihan dapat dibandingkan.</p>
            </div>
            <form method="POST" action="{{ route('admin.latih-model.store') }}"
                  data-confirm="Latih model sekarang? Model lama tetap dipakai sampai model baru lolos pemeriksaan mutu.">
                @csrf
                <button type="submit" @disabled($berjalan)
                        class="px-5 py-2.5 rounded-xl font-semibold text-sm text-white {{ $berjalan ? 'bg-slate-400 cursor-not-allowed' : ($status->perubahan > 0 ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700') }}">
                    {{ $berjalan ? 'Sedang diproses…' : 'Latih Model Sekarang' }}
                </button>
            </form>
        </div>


        {{-- Tahap 4: ringkasan dataset, model aktif, Dev2, kandidat, snapshot --}}
        <div class="grid md:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 text-sm space-y-1">
                <p class="font-semibold text-slate-900">Dataset panel</p>
                <p>Total {{ $ringkasan['total'] }} · efektif {{ $ringkasan['efektif'] }}
                   ({{ $ringkasan['in_domain'] }} in-domain + {{ $ringkasan['ood'] }} OOD)</p>
                <p>Tersisih cocok evaluasi resmi: {{ $ringkasan['tersisih'] }}</p>
                <p class="text-xs text-slate-500 break-all">Sidik {{ $ringkasan['sidik'] }}</p>
                @foreach ($ringkasan['distribusi'] as $intent => $n)
                    <p class="flex justify-between"><span>{{ $intent }}</span><span>{{ $n }}</span></p>
                @endforeach
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 text-sm space-y-1">
                <p class="font-semibold text-slate-900">Model aktif</p>
                <p class="break-all">{{ $status->hash_model_aktif ?? 'belum tercatat di panel' }}</p>
                <p>Sumber: {{ $status->sumber_model ?? '–' }} · F1 macro aktif:
                   {{ $status->f1_aktif !== null ? number_format((float) $status->f1_aktif, 4) : '–' }}</p>
                <p>Kelas aktif: {{ $kelasAktif ? count($kelasAktif).' kelas ('.implode(', ', $kelasAktif).')' : 'belum tercatat' }}</p>
                <p>Pembanding gerbang aktivasi:
                   @if ($pembanding) F1 macro {{ number_format($pembanding['f1'], 4) }} ({{ $pembanding['sumber'] }},
                   toleransi turun {{ number_format($status->toleransiF1(), 2) }})
                   @else <span class="text-red-700 font-semibold">tidak tersedia — aktivasi akan ditolak</span> @endif</p>
                <p class="font-semibold text-slate-900 pt-2">Model penelitian Dev2 (beku)</p>
                <p class="break-all text-xs">{{ $dev2['hash'] }}</p>
                <p>{{ $dev2['jumlah'] }} pertanyaan · sidik <span class="break-all text-xs">{{ $dev2['sidik'] }}</span></p>
                <p>Baseline Dev2: F1 macro {{ number_format((float) $dev2['f1'], 4) }} validasi pengembangan 309 baris, {{ count($dev2['kelas']) }} kelas.</p>
                <form method="POST" action="{{ route('admin.latih-model.pulihkan') }}"
                      data-confirm="Pulihkan model Dev2 arsip ke layanan produksi?">
                    @csrf <input type="hidden" name="sumber" value="dev2-arsip">
                    <button class="mt-2 px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold">Pulihkan Model Dev2</button>
                </form>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 text-sm space-y-2">
                <p class="font-semibold text-slate-900">Uji Model Kandidat (5002 internal)</p>
                <form method="POST" action="{{ route('admin.latih-model.uji') }}" class="space-y-2">
                    @csrf
                    <input name="pertanyaan" maxlength="300" required placeholder="Pertanyaan uji…"
                           class="w-full border border-slate-300 rounded-xl px-3 py-2">
                    <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold">Uji Model Kandidat</button>
                </form>
                @if ($hasilUji)<pre class="text-xs bg-slate-50 rounded-xl p-3 overflow-x-auto">{{ json_encode($hasilUji, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>@endif
                <p class="font-semibold text-slate-900 pt-2">Snapshot pra-demo</p>
                <form method="POST" action="{{ route('admin.latih-model.snapshot') }}" class="flex gap-2">
                    @csrf <input name="nama" required maxlength="100" placeholder="Nama snapshot"
                           class="flex-1 border border-slate-300 rounded-xl px-3 py-2">
                    <button class="px-4 py-2 rounded-xl bg-slate-800 text-white font-semibold">Buat</button>
                </form>
                @foreach ($snapshot as $snap)
                    <form method="POST" action="{{ route('admin.latih-model.snapshot-pulihkan', $snap) }}"
                          data-confirm="Pulihkan snapshot ini? Perubahan sah pengguna lain dipertahankan.">
                        @csrf <button class="text-blue-700 underline">{{ $snap->nama }} — pulihkan{{ ($snap->sesi_status ?? '') === 'aktif' ? ' (sesi demo aktif)' : '' }}</button>
                    </form>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <p class="px-4 pt-4 font-semibold text-slate-900">Riwayat pelatihan</p>
            <table class="w-full text-sm mt-2">
                <thead class="bg-slate-50 text-slate-500 text-left"><tr>
                    <th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Data</th>
                    <th class="px-4 py-3">F1 uji (baru / lama)</th><th class="px-4 py-3">Aktivasi</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($riwayat as $r)
                    @php
                        $warna = ['selesai' => 'bg-green-50 text-green-700', 'ditolak' => 'bg-amber-50 text-amber-700', 'gagal' => 'bg-red-50 text-red-700'][$r->status] ?? 'bg-blue-50 text-blue-700';
                    @endphp
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $r->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}</td>
                        <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full {{ $warna }}">{{ $r->status }}{{ $r->aktif ? ' · aktif' : '' }}</span></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $r->jumlah_latih ?? '–' }} + {{ $r->jumlah_ood ?? '–' }}{{ $r->jumlah_dilewati ? ' (−'.$r->jumlah_dilewati.' sama dgn data uji)' : '' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $r->f1_baru !== null ? number_format((float) $r->f1_baru, 4) : '–' }} / {{ $r->f1_lama !== null ? number_format((float) $r->f1_lama, 4) : '–' }}</td>
                        <td class="px-4 py-3">{{ $r->aktivasi_status ?? 'belum' }}@if($r->progres) · {{ $r->progres }}% {{ $r->tahap }}@endif</td>
                    <td class="px-4 py-3 text-slate-600 max-w-md">{{ $r->pesan }}
                        @isset($penilaian[$r->id])
                            @if (! $penilaian[$r->id]['boleh'] && ! $r->aktif)
                                <span class="block text-amber-800">{{ $penilaian[$r->id]['alasan'] }}</span>
                            @endif
                        @endisset</td>
                    <td class="px-4 py-3 space-y-2">
                        @if (in_array($r->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true))
                            <form method="POST" action="{{ route('admin.latih-model.rekonsiliasi', $r) }}">
                                @csrf <button class="px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-semibold">Rekonsiliasi Status</button>
                            </form>
                        @elseif(($r->latih_status ?? '') === 'berhasil' && ! $r->aktif)
                            @if (($penilaian[$r->id]['boleh'] ?? false))
                                <form method="POST" action="{{ route('admin.latih-model.aktifkan', $r) }}"
                                      data-confirm="Aktifkan model kandidat ini ke produksi? Backup dan rollback otomatis disiapkan.">
                                    @csrf <button class="px-3 py-1.5 rounded-lg bg-green-600 text-white text-xs font-semibold">Aktifkan Model</button>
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
        <script nonce="{{ $cspNonce ?? '' }}">setTimeout(function () { location.reload(); }, 4000); // progres disinkronkan server saat halaman dimuat; endpoint status tersedia untuk polling</script>
    @endif
</x-admin-layout>
