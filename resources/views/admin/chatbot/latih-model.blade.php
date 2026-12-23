<x-admin-layout>
    <x-slot name="header">{{ config('chatbot.panel_latih') ? 'Latih Model Chatbot' : 'Uji Chatbot dan Cadangan Dataset' }}</x-slot>

    @php
        // ── Pemetaan label tampilan saja ────────────────────────────────
        // Nilai internal (database, API, route, run_id, dev2-arsip) tidak
        // diubah; yang disederhanakan hanya bahasa antarmuka untuk admin.
        $fmt = fn ($n) => $n === null ? '–' : number_format((float) $n, 0, ',', '.');
        $fmt4 = fn ($n) => $n === null ? '–' : number_format((float) $n, 4, ',', '.');
        // Jawaban chatbot dapat memuat Markdown (**tebal**, ## judul,
        // - daftar). Modal menampilkannya sebagai teks biasa yang
        // dirapikan dan tetap di-escape Blade — HTML mentah dari
        // jawaban tidak pernah dirender.
        $rapikanJawaban = function ($teks) {
            $teks = (string) ($teks ?? '');
            $teks = preg_replace('/^#{1,6}\s+/m', '', $teks);
            $teks = preg_replace('/\*\*(.+?)\*\*/s', '$1', $teks);
            $teks = preg_replace('/__(.+?)__/s', '$1', $teks);
            $teks = preg_replace('/(?<!\*)\*([^\*\n]+)\*(?!\*)/', '$1', $teks);
            $teks = str_replace('`', '', $teks);
            return trim($teks);
        };
        $labelKategori = fn ($k) => $k === 'out_of_domain'
            ? 'Pertanyaan di luar topik'
            : ucwords(str_replace('_', ' ', (string) $k));
        $tahapSederhana = function ($tahap, $latihStatus = null) {
            $t = strtolower((string) ($tahap ?? ''));
            return match (true) {
                str_contains($t, 'simpan') => 'Menyimpan hasil',
                str_contains($t, 'evaluasi') || str_contains($t, 'validasi silang')
                    || str_contains($t, 'cv fold') => 'Mengevaluasi model',
                str_contains($t, 'latih final') || str_contains($t, 'melatih') => 'Melatih model',
                str_contains($t, 'proses') || str_contains($t, 'preprocess') => 'Memproses pertanyaan',
                str_contains($t, 'selesai') => 'Selesai',
                str_contains($t, 'gagal') => 'Gagal',
                $latihStatus === 'antre' || str_contains($t, 'antre')
                    || str_contains($t, 'memuat') || str_contains($t, 'menyiapkan')
                    || $t === '' => 'Menyiapkan data',
                default => 'Memproses pertanyaan',
            };
        };
        $labelLatih = fn ($r) => match ($r->latih_status ?? $r->status) {
            'berhasil', 'selesai' => ['Berhasil', 'bg-agritech-primary-100 text-agritech-primary-800'],
            'antre', 'berjalan' => ['Sedang diproses', 'bg-blue-100 text-blue-800'],
            'gagal' => ['Gagal', 'bg-red-100 text-red-700'],
            'ditolak' => ['Tidak memenuhi kualitas', 'bg-red-100 text-red-700'],
            default => [ucfirst((string) ($r->latih_status ?? $r->status ?? '–')), 'bg-slate-100 text-slate-700'],
        };
        $labelPenggunaan = function ($r) {
            if ($r->aktif) return ['Aktif', 'bg-agritech-primary-100 text-agritech-primary-800'];
            return match ($r->aktivasi_status ?? 'belum') {
                'menunggu-verifikasi', 'proses-aktivasi' => ['Menunggu verifikasi', 'bg-amber-100 text-amber-800'],
                'ditolak-gerbang', 'ditolak-kelas-berbeda' => ['Tidak memenuhi kualitas', 'bg-red-100 text-red-700'],
                'gagal-rollback', 'gagal-aktivasi' => ['Gagal digunakan', 'bg-red-100 text-red-700'],
                'diaktifkan' => ['Pernah digunakan', 'bg-slate-100 text-slate-700'],
                default => ['Belum digunakan', 'bg-slate-100 text-slate-700'],
            };
        };

        $terakhir = $riwayat->first();
        $aktivasiTersedia = ($aktivasiTersedia ?? false) === true;
        $menungguVerifikasi = $berjalan
            && in_array($berjalan->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true);
        $sedangBerlatih = $berjalan
            && in_array($berjalan->latih_status, ['antre', 'berjalan'], true);
        // Pelatihan berhasil terakhir yang tersedia di riwayat (termasuk
        // kandidat yang belum diaktifkan). Riwayat yang diteruskan ke
        // halaman dibatasi backend, jadi ini "terakhir yang tersedia".
        $berhasilTerakhir = $riwayat->first(fn ($r) => $r->latih_status === 'berhasil');
        $kandidatSiap = $berhasilTerakhir && ! $berhasilTerakhir->aktif
            && ! in_array($berhasilTerakhir->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true);
        $kandidatBoleh = $kandidatSiap && ($penilaian[$berhasilTerakhir->id]['boleh'] ?? false);
        $kandidatDitolak = $kandidatSiap && isset($penilaian[$berhasilTerakhir->id])
            && ! ($penilaian[$berhasilTerakhir->id]['boleh'] ?? false);

        // ── Kesesuaian dataset berbasis sidik, bukan jumlah pertanyaan ──
        // A. sidik panel saat ini, B. sidik dataset model aktif,
        // C. sidik kandidat berhasil terakhir. B hanya dipercaya dari
        // metadata tercatat (status/versi aktif), bukan fallback Dev2.
        $sidikPanel = $ringkasan['sidik'] ?? null;
        // Hash model aktif hanya dipercaya bila SHA-256 valid; hash
        // kosong/tidak valid berarti kesesuaian belum dapat diverifikasi,
        // bukan bukti model tertentu aktif (tanpa fallback Dev2).
        $hashValid = fn ($h) => is_string($h)
            && preg_match('/\A[0-9a-fA-F]{64}\z/', $h) === 1;
        $sidikAktif = null;
        if ($hashValid($status->hash_model_aktif ?? null) && ! empty($status->sidik_terlatih)) {
            $sidikAktif = (string) $status->sidik_terlatih;
        } elseif ($versiAktif && $hashValid($versiAktif->hash_model ?? null)
            && ! empty($versiAktif->sidik_dataset)
            && (empty($status->hash_model_aktif)
                || ($hashValid($status->hash_model_aktif)
                    && hash_equals(strtolower((string) $status->hash_model_aktif),
                        strtolower((string) $versiAktif->hash_model))))) {
            $sidikAktif = (string) $versiAktif->sidik_dataset;
        }
        $sidikKandidat = $berhasilTerakhir->sidik_data ?? null;
        $panelSamaAktif = $sidikAktif !== null && $sidikPanel
            && hash_equals($sidikAktif, (string) $sidikPanel);
        $panelBedaAktif = $sidikAktif !== null && $sidikPanel
            && ! hash_equals($sidikAktif, (string) $sidikPanel);
        $kandidatSesuaiPanel = $kandidatSiap && $sidikKandidat && $sidikPanel
            && hash_equals((string) $sidikKandidat, (string) $sidikPanel);
        $kandidatBedaPanel = $berhasilTerakhir && $sidikKandidat && $sidikPanel
            && ! hash_equals((string) $sidikKandidat, (string) $sidikPanel);
        // Status utama ditentukan kondisi data aktual + metadata
        // persisten, BUKAN teks flash session: flash hanya pemberitahuan
        // tindakan yang baru dilakukan, sehingga sesudah refresh/login
        // kembali status utama tetap sama. Kegagalan lama tidak relevan
        // lagi bila dataset panel sudah sama dengan model aktif dan
        // kegagalan itu terjadi sebelum pemulihan cadangan terakhir yang
        // tercatat (dipulihkan_at), atau dilatih pada dataset yang sudah
        // berbeda dari panel saat ini. Kegagalan BARU sesudah pemulihan
        // tetap diinformasikan jujur. Riwayat kegagalan tidak dihapus.
        // Dari controller: max(dipulihkan_at) SELURUH riwayat snapshot.
        // Fallback daftar tampil hanya bila variabel tidak diteruskan.
        $pulihTerakhirAt = isset($pulihTerakhirAt) && $pulihTerakhirAt
            ? ($pulihTerakhirAt instanceof \Carbon\CarbonInterface
                ? $pulihTerakhirAt : \Carbon\Carbon::parse($pulihTerakhirAt))
            : collect($snapshot ?? [])->pluck('dipulihkan_at')->filter()->max();
        $gagalTerakhir = $terakhir
            && ($terakhir->latih_status === 'gagal' || $terakhir->status === 'gagal');
        $waktuGagal = $gagalTerakhir
            ? ($terakhir->selesai_at ?? $terakhir->mulai_at ?? $terakhir->created_at) : null;
        $gagalSebelumPulih = $panelSamaAktif && $pulihTerakhirAt && $waktuGagal
            && $waktuGagal->lessThanOrEqualTo($pulihTerakhirAt);
        $gagalDatasetLama = $panelSamaAktif && $terakhir && $terakhir->sidik_data
            && $sidikPanel && ! hash_equals((string) $terakhir->sidik_data, (string) $sidikPanel);
        $gagalRelevan = $gagalTerakhir && ! $gagalSebelumPulih && ! $gagalDatasetLama;
        $ditolakRelevan = $kandidatDitolak && ! $panelSamaAktif;

        // Satu notifikasi utama. Prioritas: menunggu verifikasi >
        // pelatihan berjalan > kegagalan relevan > kesesuaian model
        // aktif > kandidat yang sesuai > perubahan belum dipelajari.
        if ($menungguVerifikasi) {
            $notif = ['kuning', 'Status penggunaan model baru masih menunggu verifikasi.',
                'Hasilnya belum dipastikan sistem. Periksa status pada riwayat pelatihan sebelum mengambil tindakan lain.'];
        } elseif ($sedangBerlatih || $berjalan) {
            $notif = ['biru', 'Pelatihan model sedang berlangsung.',
                'Chatbot tetap menggunakan model yang sedang aktif selama proses ini.'];
        } elseif ($ditolakRelevan) {
            $notif = ['merah', 'Model baru selesai dilatih, tetapi tidak memenuhi pemeriksaan kualitas.',
                'Model tersebut belum dapat digunakan. Lihat alasan pada detail riwayat pelatihan.'];
        } elseif ($gagalRelevan) {
            $notif = ['merah', 'Pelatihan model gagal. Silakan periksa detail kesalahan.',
                $sidikAktif !== null
                    ? 'Chatbot tetap menggunakan model yang sedang aktif.'
                    : 'Kesesuaian data dengan model aktif belum dapat diverifikasi.'];
        } elseif ($panelSamaAktif && $kandidatSesuaiPanel && $kandidatBoleh) {
            // Kandidat berhasil dengan dataset yang juga identik dengan
            // model aktif: informasikan, tanpa menyatakan produksi berganti.
            $notif = ['hijau', 'Model baru berhasil dilatih. Uji terlebih dahulu sebelum digunakan.',
                'Dataset pelatihan sama dengan dataset model yang sedang digunakan, jadi chatbot tetap memakai model saat ini sampai Anda memilih menggunakan model baru.'
                .($aktivasiTersedia ? '' : ' Fitur penggunaan model sementara belum tersedia, jadi model baru belum dapat digunakan.')];
        } elseif ($panelSamaAktif) {
            $notif = ['hijau', 'Chatbot sudah menggunakan data terbaru.',
                'Tidak ada perubahan pertanyaan yang menunggu pelatihan.'];
        } elseif ($sidikAktif === null) {
            $notif = ['kuning', 'Kesesuaian data dengan model aktif belum dapat diverifikasi.',
                'Informasi model aktif belum tercatat lengkap di panel, sehingga kesesuaian dataset belum dapat dipastikan.'];
        } elseif ($kandidatSesuaiPanel && $kandidatBoleh) {
            $notif = ['hijau', 'Model baru berhasil dilatih. Uji terlebih dahulu sebelum digunakan.',
                'Chatbot masih menggunakan model sebelumnya sampai Anda memilih untuk menggunakan model baru.'
                .($aktivasiTersedia ? '' : ' Fitur penggunaan model sementara belum tersedia, jadi model baru belum dapat digunakan.')];
        } elseif ($panelBedaAktif && $kandidatBedaPanel) {
            $notif = ['kuning', 'Dataset telah diperbarui sejak pelatihan terakhir. Latih kembali model untuk mempelajari perubahan terbaru.',
                'Model hasil pelatihan terakhir belum mempelajari perubahan data sesudah pelatihan tersebut.'];
        } elseif ($panelBedaAktif) {
            $notif = ['kuning', (int) $status->perubahan > 0
                    ? 'Terdapat '.$fmt($status->perubahan).' perubahan data. Latih model untuk mempelajari perubahan terbaru.'
                    : 'Terdapat perubahan data. Latih model untuk mempelajari perubahan terbaru.',
                'Pertanyaan yang ditambah atau diubah baru dikenali chatbot setelah model dilatih.'];
        } else {
            $notif = ['kuning', 'Kesesuaian data dengan model aktif belum dapat diverifikasi.',
                'Informasi model aktif belum tercatat lengkap di panel, sehingga kesesuaian dataset belum dapat dipastikan.'];
        }
        $gayaNotif = [
            'hijau' => 'bg-agritech-primary-50 border-agritech-primary-200 text-agritech-primary-900',
            'biru' => 'bg-blue-50 border-blue-200 text-blue-900',
            'kuning' => 'bg-amber-50 border-amber-200 text-amber-900',
            'merah' => 'bg-red-50 border-red-200 text-red-800',
        ][$notif[0]];
        $titikNotif = [
            'hijau' => 'bg-agritech-primary-500', 'biru' => 'bg-blue-500',
            'kuning' => 'bg-amber-500', 'merah' => 'bg-red-500',
        ][$notif[0]];

        // Model yang digunakan: satu bagian gabungan, tanpa istilah teknis.
        $sumberInternal = (string) ($status->sumber_model ?? '');
        $adalahBawaan = $sumberInternal === 'dev2-arsip'
            || str_starts_with($sumberInternal, 'pulihan:dev2-arsip')
            || ($status->hash_model_aktif && hash_equals((string) $dev2['hash'], (string) $status->hash_model_aktif));
        $metadataTercatat = (bool) ($status->hash_model_aktif || $sumberInternal !== '' || $versiAktif || $aktif);
        $sumberLabel = ! $metadataTercatat ? 'Belum tercatat'
            : ($adalahBawaan ? 'Model bawaan' : 'Hasil pelatihan');
        $jumlahDataModel = $versiAktif->jumlah_dataset
            ?? $aktif->jumlah_efektif
            ?? ($adalahBawaan ? $dev2['jumlah'] : null);
        // Terakhir dilatih melalui panel: pelatihan berhasil terakhir yang
        // tersedia di riwayat, termasuk kandidat yang belum diaktifkan.
        // Bukan hanya model aktif. Tanpa riwayat berhasil, pakai catatan
        // lama status->dilatih_at bila ada; selain itu jujur belum pernah /
        // tidak tercatat pada riwayat yang ditampilkan.
        $terakhirDilatihPanel = $berhasilTerakhir
            ? ($berhasilTerakhir->selesai_at ?? $berhasilTerakhir->mulai_at ?? $berhasilTerakhir->created_at)
            : ($status->dilatih_at ?? null);
        $labelTerakhirDilatih = $terakhirDilatihPanel
            ? $terakhirDilatihPanel->timezone(config('app.timezone'))->translatedFormat('d M Y H:i')
            : ($riwayat->isEmpty() ? 'Belum pernah' : 'Tidak tercatat pada riwayat yang ditampilkan');
        // Terakhir diaktifkan terpisah dari terakhir dilatih.
        $waktuAktivasi = $versiAktif->diaktifkan_at ?? $aktif->diaktifkan_at ?? null;
        $labelTerakhirDiaktifkan = $waktuAktivasi
            ? $waktuAktivasi->timezone(config('app.timezone'))->translatedFormat('d M Y H:i')
            : 'Tidak tercatat';
        $hashAktif = $status->hash_model_aktif ?? ($adalahBawaan ? $dev2['hash'] : null);
    @endphp

    <div class="space-y-5 max-w-7xl mx-auto">
        <p class="-mt-3 text-sm text-slate-600">Kelola dan perbarui kemampuan chatbot berdasarkan data pertanyaan yang tersedia.</p>

        @if (session('success'))
            <div class="p-4 bg-agritech-primary-50 border border-agritech-primary-200 text-agritech-primary-800 rounded-2xl shadow-sm" role="status">{{ session('success') }}</div>
        @endif
        @if (session('warning'))
            <div class="p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-2xl shadow-sm" role="status">{{ session('warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl shadow-sm" role="alert">
                @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif

        {{-- Status chatbot --}}
        <section class="p-4 sm:p-5 border rounded-2xl shadow-sm {{ $gayaNotif }}" aria-live="polite">
            <p class="font-semibold flex items-start gap-2.5">
                <span class="mt-1.5 inline-block w-2.5 h-2.5 shrink-0 rounded-full {{ $titikNotif }}"></span>
                <span id="latih-judul">{{ $notif[1] }}</span>
            </p>
            <p class="text-sm mt-1 ml-5 opacity-90">{{ $notif[2] }}</p>

            @if ($berjalan)
                <div class="mt-4 ml-0 sm:ml-5 rounded-xl bg-white/70 border border-white p-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                        <p class="font-semibold">
                            <span id="latih-tahap">{{ $menungguVerifikasi ? 'Menunggu verifikasi' : $tahapSederhana($berjalan->tahap, $berjalan->latih_status) }}</span>
                        </p>
                        <p class="tabular-nums font-semibold"><span id="latih-progres">{{ $berjalan->progres ?? 0 }}%</span></p>
                    </div>
                    <div class="h-2.5 bg-slate-200 rounded-full mt-2.5 overflow-hidden" role="progressbar"
                         aria-label="Progres pelatihan" aria-valuemin="0" aria-valuemax="100"
                         aria-valuenow="{{ $berjalan->progres ?? 0 }}">
                        <div id="latih-bar" class="h-2.5 bg-gradient-to-r from-agritech-primary-500 to-agritech-primary-700 rounded-full transition-all duration-500"
                             style="width: {{ $berjalan->progres ?? 0 }}%"></div>
                    </div>
                    <p class="text-xs text-slate-600 mt-2">
                        Status pelatihan: <span id="latih-status">{{ $labelLatih($berjalan)[0] }}</span>
                        · Status penggunaan: <span id="latih-aktivasi">{{ $labelPenggunaan($berjalan)[0] }}</span>
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Progres diperbarui otomatis dari layanan pelatihan.</p>
                </div>
            @endif
        </section>

        {{-- Kartu ringkasan --}}
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4" aria-label="Ringkasan data chatbot">
            @foreach ([
                ['Total Pertanyaan', $ringkasan['total'], 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
                ['Kategori Pertanyaan', count($ringkasan['distribusi']), 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-5 5a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
                ['Perubahan Data', $status->perubahan, 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
            ] as [$judulKartu, $nilaiKartu, $ikonKartu])
                <article class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex items-center gap-4">
                    <span class="inline-flex items-center justify-center w-11 h-11 shrink-0 rounded-xl bg-agritech-primary-50 text-agritech-primary-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $ikonKartu }}"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm text-slate-500">{{ $judulKartu }}</p>
                        <p class="text-2xl font-bold text-slate-900 tabular-nums leading-tight">{{ $fmt($nilaiKartu) }}</p>
                    </div>
                </article>
            @endforeach
        </section>

        {{-- Model yang digunakan + aksi utama --}}
        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-5">
                <div class="min-w-0">
                    <h3 class="font-semibold text-lg text-agritech-primary-900">Model yang Digunakan</h3>
                    <dl class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-x-10 gap-y-2.5 text-sm">
                        <div class="flex items-center gap-2">
                            <dt class="text-slate-500">Status</dt>
                            @if ($metadataTercatat)
                                <dd><span class="inline-flex px-2.5 py-1 rounded-full bg-agritech-primary-100 text-agritech-primary-800 text-xs font-semibold">Aktif</span></dd>
                            @else
                                <dd><span class="inline-flex px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">Belum tercatat</span></dd>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <dt class="text-slate-500">Sumber</dt>
                            <dd class="font-semibold text-slate-800">{{ $sumberLabel }}</dd>
                        </div>
                        @if ($jumlahDataModel !== null)
                            <div class="flex items-center gap-2">
                                <dt class="text-slate-500">Jumlah data pelatihan</dt>
                                <dd class="font-semibold text-slate-800 tabular-nums">{{ $fmt($jumlahDataModel) }} pertanyaan</dd>
                            </div>
                        @endif
                        <div class="flex items-center gap-2">
                            <dt class="text-slate-500">Terakhir dilatih melalui panel</dt>
                            <dd class="font-semibold text-slate-800">{{ $labelTerakhirDilatih }}</dd>
                        </div>
                        <div class="flex items-center gap-2">
                            <dt class="text-slate-500">Terakhir diaktifkan</dt>
                            <dd class="font-semibold text-slate-800">{{ $labelTerakhirDiaktifkan }}</dd>
                        </div>
                    </dl>
                    @unless ($metadataTercatat)
                        <p class="text-sm text-amber-800 mt-3">Informasi model yang digunakan belum tercatat di panel, sehingga statusnya belum dapat dipastikan dari halaman ini.</p>
                    @endunless
                    @unless ($aktivasiTersedia)
                        <p class="text-sm text-slate-600 bg-slate-50 border border-slate-100 rounded-xl px-3.5 py-2.5 mt-3">
                            @if (config('chatbot.panel_latih'))
                                Fitur penggunaan dan pemulihan model sementara belum tersedia.
                                Pelatihan dan pengujian model baru tetap dapat dilakukan.
                            @else
                                Pelatihan dan penggantian model dilakukan secara offline, tidak dari panel ini.
                                Uji Chatbot dan cadangan dataset tetap dapat digunakan.
                            @endif
                        </p>
                    @endunless
                </div>

                <div class="flex flex-col sm:flex-row lg:flex-col gap-2.5 w-full sm:w-auto">
                    @if (config('chatbot.panel_latih'))
                    <form id="form-latih-model" method="POST" action="{{ route('admin.latih-model.store') }}"
                          data-confirm="Apakah Anda ingin melatih model menggunakan data pertanyaan terbaru? Chatbot tetap menggunakan model yang sedang aktif selama proses pelatihan.">
                        @csrf
                        <button type="submit" @disabled($berjalan)
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl font-semibold text-sm text-white shadow-sm {{ $berjalan ? 'bg-slate-400 cursor-not-allowed' : 'bg-agritech-primary-600 hover:bg-agritech-primary-700' }}">
                            {{ $berjalan ? 'Pelatihan Sedang Berlangsung' : 'Latih Model Sekarang' }}
                        </button>
                    </form>
                    @endif
                    <a href="{{ route('admin.chatbot.dataset.index') }}"
                       class="inline-flex justify-center px-5 py-2.5 rounded-xl font-semibold text-sm bg-white border border-slate-300 text-slate-700 hover:bg-slate-50">
                        Kelola Pertanyaan
                    </a>
                </div>
            </div>
        </section>

        {{-- Riwayat pelatihan --}}
        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 pt-5 pb-3">
                <h3 class="font-semibold text-lg text-agritech-primary-900">Riwayat Pelatihan</h3>
                <p class="text-sm text-slate-500 mt-0.5">Model hasil pelatihan dapat diuji terlebih dahulu sebelum digunakan oleh chatbot.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[760px]">
                    <thead class="bg-agritech-primary-50 text-agritech-primary-900 text-left">
                        <tr>
                            <th class="px-4 py-3 font-semibold">No.</th>
                            <th class="px-4 py-3 font-semibold">Tanggal dan Waktu</th>
                            <th class="px-4 py-3 font-semibold text-right">Jumlah Data</th>
                            <th class="px-4 py-3 font-semibold">Status Pelatihan</th>
                            <th class="px-4 py-3 font-semibold">Status Penggunaan</th>
                            <th class="px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse ($riwayat as $r)
                        @php
                            [$latihLabel, $latihWarna] = $labelLatih($r);
                            [$pakaiLabel, $pakaiWarna] = $labelPenggunaan($r);
                            $jumlahData = $r->jumlah_efektif
                                ?? (($r->jumlah_latih ?? 0) + ($r->jumlah_ood ?? 0) ?: null);
                            $bolehGunakan = $r->latih_status === 'berhasil' && ! $r->aktif
                                && ($penilaian[$r->id]['boleh'] ?? false);
                        @endphp
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="px-4 py-3.5 tabular-nums text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                {{ $r->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y') }}
                                <span class="block text-xs text-slate-500">{{ $r->created_at->timezone(config('app.timezone'))->format('H:i') }} WIB</span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap tabular-nums text-right font-medium">{{ $fmt($jumlahData) }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $latihWarna }}">{{ $latihLabel }}</span>
                                @if (in_array($r->latih_status, ['antre', 'berjalan'], true))
                                    <span class="block text-xs text-slate-500 mt-1">{{ $tahapSederhana($r->tahap, $r->latih_status) }} · {{ $r->progres ?? 0 }}%</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $pakaiWarna }}">{{ $pakaiLabel }}</span>
                                @if ($r->latih_status === 'berhasil' && $r->sidik_data && $sidikPanel
                                    && ! hash_equals((string) $r->sidik_data, (string) $sidikPanel))
                                    <span class="block text-xs text-slate-500 mt-1">Dataset pelatihan berbeda dari dataset saat ini.</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap gap-1.5 min-w-[220px]">
                                    <button type="button" data-buka-modal="detail-run-{{ $r->id }}"
                                            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                                        Detail
                                    </button>
                                    @if ($r->latih_status === 'berhasil' && $r->run_id)
                                        <button type="button" data-buka-modal="modal-uji-chatbot"
                                                data-uji-run="{{ $r->run_id }}"
                                                data-uji-identitas="Model hasil pelatihan {{ $r->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}"
                                                class="px-3 py-1.5 rounded-lg bg-agritech-secondary-600 hover:bg-agritech-secondary-700 text-white text-xs font-semibold shadow-sm">
                                            Uji Chatbot
                                        </button>
                                    @endif
                                    @if (in_array($r->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true))
                                        <form method="POST" action="{{ route('admin.latih-model.rekonsiliasi', $r) }}">
                                            @csrf
                                            <button class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap">
                                                Periksa Status
                                            </button>
                                        </form>
                                    @elseif ($bolehGunakan)
                                        <form method="POST" action="{{ route('admin.latih-model.aktifkan', $r) }}"
                                              data-confirm="Gunakan model hasil pelatihan ini untuk chatbot? Model sebelumnya akan dicadangkan dan dapat dipulihkan apabila terjadi masalah.">
                                            @csrf
                                            <button @disabled(! $aktivasiTersedia)
                                                    @unless($aktivasiTersedia) title="Fitur penggunaan dan pemulihan model sementara belum tersedia." @endunless
                                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm whitespace-nowrap {{ $aktivasiTersedia ? 'bg-agritech-primary-600 hover:bg-agritech-primary-700 text-white' : 'bg-slate-300 text-slate-600 cursor-not-allowed' }}">
                                                Gunakan Model Ini
                                            </button>
                                        </form>
                                    @endif
                                    @if ($r->latih_status === 'berhasil' && $r->run_id && ! $r->aktif
                                        && $r->aktivasi_status === 'diaktifkan')
                                        <form method="POST" action="{{ route('admin.latih-model.pulihkan') }}"
                                              data-confirm="Pulihkan model hasil pelatihan ini untuk digunakan kembali oleh chatbot?">
                                            @csrf
                                            <input type="hidden" name="sumber" value="{{ $r->run_id }}">
                                            <button @disabled(! $aktivasiTersedia)
                                                    @unless($aktivasiTersedia) title="Fitur penggunaan dan pemulihan model sementara belum tersedia." @endunless
                                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm {{ $aktivasiTersedia ? 'bg-slate-700 hover:bg-slate-800 text-white' : 'bg-slate-300 text-slate-600 cursor-not-allowed' }}">
                                                Pulihkan
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                @if ($r->latih_status === 'berhasil' && ! $r->aktif
                                    && isset($penilaian[$r->id]) && ! ($penilaian[$r->id]['boleh'] ?? false)
                                    && ! in_array($r->aktivasi_status, ['menunggu-verifikasi', 'proses-aktivasi'], true))
                                    <p class="text-xs text-red-700 mt-2 max-w-xs">Belum dapat digunakan karena tidak memenuhi pemeriksaan kualitas. Model ini tetap dapat diuji.</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada riwayat pelatihan model.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Pengaturan lanjutan: tertutup secara bawaan --}}
        <details id="pengaturan-lanjutan" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between gap-3 hover:bg-slate-50">
                <span>
                    <span class="block font-semibold text-agritech-primary-900">Pengaturan Lanjutan</span>
                    <span class="block text-sm text-slate-500 mt-0.5">Informasi dataset, cadangan, pemulihan model, dan informasi teknis.</span>
                </span>
                <svg class="w-5 h-5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </summary>

            <div class="border-t border-slate-100 divide-y divide-slate-100">
                {{-- A. Informasi dataset --}}
                <details id="lanjutan-dataset" class="group">
                    <summary class="px-5 py-3.5 cursor-pointer list-none font-semibold text-sm text-slate-800 hover:bg-slate-50">A. Informasi Dataset</summary>
                    <div class="px-5 pb-5 grid lg:grid-cols-2 gap-6 text-sm">
                        <div>
                            <p class="font-medium text-slate-700 mb-2">Distribusi kategori pertanyaan</p>
                            <div class="space-y-1">
                                @foreach ($ringkasan['distribusi'] as $kategori => $n)
                                    <p class="flex justify-between items-center gap-3 py-0.5">
                                        <span class="inline-flex px-2 py-0.5 rounded-full bg-agritech-primary-50 text-agritech-primary-800 text-xs font-medium">
                                            {{ $labelKategori($kategori) }} <span class="text-agritech-primary-600">({{ $kategori }})</span>
                                        </span>
                                        <span class="font-semibold tabular-nums">{{ $fmt($n) }}</span>
                                    </p>
                                @endforeach
                            </div>
                        </div>
                        <dl class="space-y-2 self-start">
                            @foreach ([
                                ['Total pertanyaan', $ringkasan['total']],
                                ['Pertanyaan sesuai topik', $ringkasan['in_domain']],
                                ['Pertanyaan di luar topik', $ringkasan['ood']],
                                ['Dataset efektif', $ringkasan['efektif']],
                                ['Data tersisih', $ringkasan['tersisih']],
                                ['Kelompok validasi silang', $ringkasan['jumlah_kelompok'] ?? null],
                            ] as [$label, $nilai])
                                <div class="flex justify-between gap-4 border-b border-slate-50 pb-1.5">
                                    <dt class="text-slate-500">{{ $label }}</dt>
                                    <dd class="font-semibold tabular-nums">{{ $fmt($nilai) }}</dd>
                                </div>
                            @endforeach
                            <p class="text-xs text-slate-500 pt-1">
                                Pelatihan memakai pertanyaan pada dataset{{ $status->latihHanyaValid() ? ' yang berstatus tervalidasi' : '' }}.
                                Data evaluasi pengembangan tetap sama agar hasil antar pelatihan dapat dibandingkan.
                            </p>
                        </dl>
                    </div>
                </details>

                {{-- B. Cadangan dan pemulihan dataset --}}
                <details id="lanjutan-cadangan" class="group">
                    <summary class="px-5 py-3.5 cursor-pointer list-none font-semibold text-sm text-slate-800 hover:bg-slate-50">B. Cadangan dan Pemulihan Dataset</summary>
                    <div class="px-5 pb-5 text-sm space-y-4">
                        <p class="text-slate-600">
                            Cadangan dataset menyimpan kondisi pertanyaan, kategori, basis pengetahuan, dan informasi model saat cadangan dibuat.
                            Cadangan ini digunakan untuk memulihkan perubahan dataset sesuai mekanisme sistem, sambil mempertahankan perubahan sah pengguna lain.
                        </p>
                        <form method="POST" action="{{ route('admin.latih-model.snapshot') }}" class="flex flex-col sm:flex-row gap-2 max-w-xl">
                            @csrf
                            <label class="sr-only" for="nama-cadangan">Nama cadangan dataset</label>
                            <input id="nama-cadangan" name="nama" required maxlength="100" placeholder="Nama cadangan, misalnya sebelum demonstrasi"
                                   class="flex-1 min-w-0 border border-slate-300 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-agritech-primary-500 focus:border-agritech-primary-500">
                            <button class="px-4 py-2 rounded-xl bg-slate-700 hover:bg-slate-800 text-white font-semibold shadow-sm shrink-0">Buat Cadangan Dataset</button>
                        </form>
                        <div>
                            <p class="font-medium text-slate-700 mb-2">Daftar cadangan</p>
                            @forelse ($snapshot as $snap)
                                <div class="flex flex-wrap items-center justify-between gap-3 py-2 border-b border-slate-50">
                                    <div>
                                        <p class="font-medium">{{ $snap->nama }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ $snap->created_at?->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                                            @if (($snap->sesi_status ?? '') === 'aktif')
                                                · <span class="font-semibold text-amber-700">Sesi cadangan aktif</span>
                                            @elseif ($snap->dipulihkan_at)
                                                · Sudah dipulihkan {{ $snap->dipulihkan_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                                            @endif
                                        </p>
                                    </div>
                                    <form method="POST" action="{{ route('admin.latih-model.snapshot-pulihkan', $snap) }}"
                                          data-confirm="Pulihkan cadangan dataset ini? Perubahan sah pengguna lain akan dipertahankan.">
                                        @csrf
                                        <button class="px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                                            Pulihkan Cadangan
                                        </button>
                                    </form>
                                </div>
                            @empty
                                <p class="text-slate-500">Belum ada cadangan dataset.</p>
                            @endforelse
                        </div>
                    </div>
                </details>

                {{-- C. Pemulihan model --}}
                <details id="lanjutan-pemulihan-model" class="group">
                    <summary class="px-5 py-3.5 cursor-pointer list-none font-semibold text-sm text-slate-800 hover:bg-slate-50">C. Pemulihan Model</summary>
                    <div class="px-5 pb-5 text-sm space-y-3">
                        <p class="text-slate-600">
                            Model yang akan dipulihkan adalah <strong>model bawaan</strong>
                            ({{ $fmt($dev2['jumlah']) }} pertanyaan, {{ count($dev2['kelas']) }} kategori pertanyaan).
                            @if ($adalahBawaan && $metadataTercatat)
                                Model bawaan saat ini sudah digunakan oleh chatbot.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('admin.latih-model.pulihkan') }}"
                              data-confirm="Pulihkan model bawaan untuk digunakan kembali oleh chatbot?">
                            @csrf
                            <input type="hidden" name="sumber" value="dev2-arsip">
                            <button @disabled(! $aktivasiTersedia)
                                    @unless($aktivasiTersedia) title="Fitur penggunaan dan pemulihan model sementara belum tersedia." @endunless
                                    class="px-4 py-2 rounded-xl font-semibold shadow-sm {{ $aktivasiTersedia ? 'bg-slate-700 hover:bg-slate-800 text-white' : 'bg-slate-300 text-slate-600 cursor-not-allowed' }}">
                                Pulihkan Model Bawaan
                            </button>
                        </form>
                        @unless ($aktivasiTersedia)
                            <p class="text-slate-600">Fitur penggunaan dan pemulihan model sementara belum tersedia.</p>
                        @endunless
                    </div>
                </details>

                {{-- D. Informasi teknis --}}
                <details id="lanjutan-teknis" class="group">
                    <summary class="px-5 py-3.5 cursor-pointer list-none font-semibold text-sm text-slate-800 hover:bg-slate-50">D. Informasi Teknis</summary>
                    <div class="px-5 pb-5 text-sm">
                        <dl class="grid md:grid-cols-2 gap-x-10 gap-y-3">
                            <div>
                                <dt class="text-slate-500">Hash model aktif</dt>
                                <dd class="mt-0.5 flex items-center gap-2">
                                    <code class="text-xs break-all">{{ $hashAktif ? substr($hashAktif, 0, 16).'…' : 'belum tercatat' }}</code>
                                    @if ($hashAktif)
                                        <button type="button" data-salin="{{ $hashAktif }}"
                                                class="text-xs font-semibold text-agritech-primary-700 hover:underline shrink-0">Salin lengkap</button>
                                    @endif
                                </dd>
                                @if ($hashAktif)<dd class="text-[11px] text-slate-400 break-all mt-1">{{ $hashAktif }}</dd>@endif
                            </div>
                            <div>
                                <dt class="text-slate-500">Sidik dataset</dt>
                                <dd class="mt-0.5 flex items-center gap-2">
                                    <code class="text-xs break-all">{{ substr($ringkasan['sidik'], 0, 24) }}…</code>
                                    <button type="button" data-salin="{{ $ringkasan['sidik'] }}"
                                            class="text-xs font-semibold text-agritech-primary-700 hover:underline shrink-0">Salin lengkap</button>
                                </dd>
                                <dd class="text-[11px] text-slate-400 break-all mt-1">{{ $ringkasan['sidik'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Sumber internal model aktif</dt>
                                <dd class="font-medium mt-0.5">{{ $status->sumber_model ?? 'belum tercatat' }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Versi model</dt>
                                <dd class="font-medium mt-0.5">
                                    @if ($versiAktif)
                                        #{{ $versiAktif->id }} · {{ $versiAktif->varian ?? 'V3' }}
                                        @if ($versiAktif->run_id) · {{ $versiAktif->run_id }} @endif
                                    @else
                                        Belum tercatat
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Konfigurasi threshold</dt>
                                <dd class="font-medium mt-0.5">
                                    V3 · tau_p {{ number_format((float) ($versiAktif->tau_p ?? 0.30), 2, ',', '.') }}
                                    · tau_s {{ number_format((float) ($versiAktif->tau_s ?? 0.15), 2, ',', '.') }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Macro F1 model aktif</dt>
                                <dd class="font-medium mt-0.5 tabular-nums">{{ $fmt4($status->f1_aktif) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Baseline pemeriksaan kualitas</dt>
                                <dd class="font-medium mt-0.5">
                                    @if ($pembanding)
                                        Macro F1 <span class="tabular-nums">{{ $fmt4($pembanding['f1']) }}</span>
                                        ({{ $pembanding['sumber'] }})
                                    @else
                                        <span class="text-red-700 font-semibold">Tidak tersedia — model baru tidak dapat digunakan</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Toleransi pemeriksaan kualitas</dt>
                                <dd class="font-medium mt-0.5 tabular-nums">Penurunan Macro F1 maksimum {{ number_format($status->toleransiF1(), 2, ',', '.') }}</dd>
                            </div>
                            <div class="md:col-span-2">
                                <dt class="text-slate-500">Kategori model aktif</dt>
                                <dd class="font-medium mt-0.5">
                                    {{ $kelasAktif ? count($kelasAktif).' kategori: '.implode(', ', $kelasAktif) : 'Belum tercatat' }}
                                </dd>
                            </div>
                            <div class="md:col-span-2 rounded-xl bg-slate-50 border border-slate-100 p-4 space-y-1.5">
                                <p class="font-semibold text-slate-800">Identitas model bawaan (Dev2)</p>
                                <p class="text-xs break-all">Hash: {{ $dev2['hash'] }}</p>
                                <p class="text-xs break-all">Sidik dataset: {{ $dev2['sidik'] }}</p>
                                <p>{{ $fmt($dev2['jumlah']) }} pertanyaan · {{ count($dev2['kelas']) }} kategori ·
                                   Baseline Macro F1 <span class="tabular-nums">{{ $fmt4($dev2['f1']) }}</span>
                                   dari validasi pengembangan 309 baris.</p>
                            </div>
                        </dl>
                    </div>
                </details>
            </div>
        </details>
    </div>

    {{-- Modal konfirmasi pelatihan --}}
    <div id="modal-konfirmasi-latih" class="fixed inset-0 z-[70] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi-latih">
        <button type="button" data-tutup-modal class="absolute inset-0 bg-slate-900/50" aria-label="Tutup konfirmasi"></button>
        <div class="relative w-full max-w-md bg-white rounded-2xl shadow-xl p-6">
            <h3 id="judul-konfirmasi-latih" class="font-semibold text-lg text-slate-900">Latih Model Chatbot</h3>
            <p class="text-sm text-slate-600 mt-2">
                Apakah Anda ingin melatih model menggunakan data pertanyaan terbaru?
                Chatbot tetap menggunakan model yang sedang aktif selama proses pelatihan.
            </p>
            <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 mt-6">
                <button type="button" data-tutup-modal
                        class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700">Batal</button>
                <button type="button" id="tombol-mulai-pelatihan"
                        class="px-4 py-2.5 rounded-xl bg-agritech-primary-600 hover:bg-agritech-primary-700 text-white text-sm font-semibold shadow-sm">Mulai Pelatihan</button>
            </div>
        </div>
    </div>

    {{-- Modal uji chatbot hasil pelatihan --}}
    <div id="modal-uji-chatbot" data-buka-otomatis="{{ ($hasilUji || $errors->has('uji')) ? '1' : '0' }}"
         class="fixed inset-0 z-[70] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-uji-chatbot">
        <button type="button" data-tutup-modal class="absolute inset-0 bg-slate-900/50" aria-label="Tutup uji chatbot"></button>
        <div class="relative w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-xl p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 id="judul-uji-chatbot" class="font-semibold text-lg text-slate-900">Uji Chatbot</h3>
                    <p id="identitas-uji" class="text-sm text-slate-500 mt-0.5">Pilih model hasil pelatihan yang ingin diuji.</p>
                    <p class="text-xs text-slate-500 mt-1">Jawaban memakai <strong>data contoh</strong> akun pekebun khusus pengujian yang terisolasi — bukan data pekebun asli dan tidak tampil di marketplace.</p>
                    @if (! ($ujiSiap ?? false))
                        <p class="text-sm text-red-700 bg-red-50 border border-red-100 rounded-xl px-3.5 py-2.5 mt-2" role="alert">Akun khusus pengujian belum disiapkan di server, sehingga pengujian belum dapat dijalankan. Hubungi pengelola sistem.</p>
                    @endif
                </div>
                <button type="button" data-tutup-modal class="text-slate-400 hover:text-slate-700 text-2xl leading-none" aria-label="Tutup">&times;</button>
            </div>

            <form id="form-uji-chatbot" method="POST" action="{{ route('admin.latih-model.uji') }}" class="space-y-3 mt-5">
                @csrf
                <div>
                    <label for="uji-run-id" class="block text-sm font-medium text-slate-700 mb-1.5">Model hasil pelatihan</label>
                    <select id="uji-run-id" name="run_id" required
                            class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-agritech-primary-500 focus:border-agritech-primary-500">
                        <option value="">— pilih model hasil pelatihan —</option>
                        @foreach ($riwayat->where('latih_status', 'berhasil') as $k)
                            <option value="{{ $k->run_id }}"
                                    data-identitas="Model hasil pelatihan {{ $k->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}"
                                    @selected(($hasilUji['run_id'] ?? '') === $k->run_id)>
                                {{ $k->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                                · {{ $fmt($k->jumlah_efektif ?? (($k->jumlah_latih ?? 0) + ($k->jumlah_ood ?? 0))) }} data
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="uji-pertanyaan" class="block text-sm font-medium text-slate-700 mb-1.5">Pertanyaan</label>
                    <textarea id="uji-pertanyaan" name="pertanyaan" maxlength="300" required rows="3"
                              placeholder="Tulis pertanyaan seperti yang diajukan pengguna…"
                              class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-agritech-primary-500 focus:border-agritech-primary-500">{{ $hasilUji ? '' : old('pertanyaan') }}</textarea>
                </div>
                <p id="status-uji" class="hidden text-sm text-blue-800 bg-blue-50 border border-blue-100 rounded-xl px-3.5 py-2.5" role="status">
                    Mengirim pertanyaan ke model yang dipilih…
                </p>
                @error('uji')
                    <p class="text-sm text-red-700 bg-red-50 border border-red-100 rounded-xl px-3.5 py-2.5" role="alert">{{ $message }}</p>
                @enderror
                <div class="flex justify-end gap-2">
                    <button type="button" data-tutup-modal
                            class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700">Tutup</button>
                    <button id="tombol-kirim-uji" type="submit"
                            class="px-5 py-2.5 rounded-xl bg-agritech-secondary-600 hover:bg-agritech-secondary-700 text-white text-sm font-semibold shadow-sm">Kirim</button>
                </div>
            </form>

            @if ($hasilUji)
                <div id="hasil-uji" data-run-id="{{ $hasilUji['run_id'] ?? '' }}"
                     class="mt-5 rounded-2xl bg-agritech-primary-50 border border-agritech-primary-100 p-4">
                    @if (! empty($hasilUji['pertanyaan']))
                        <p class="text-xs font-semibold uppercase tracking-wide text-agritech-primary-700">Pertanyaan Anda</p>
                        <p class="text-sm text-slate-800 mt-1.5 whitespace-pre-line">{{ $hasilUji['pertanyaan'] }}</p>
                    @endif
                    @if (($hasilUji['sumber'] ?? '') === 'error')
                        <p class="text-sm text-red-700 bg-red-50 border border-red-100 rounded-xl px-3.5 py-2.5 mt-3" role="alert">
                            Klasifikasi pertanyaan berhasil{{ isset($hasilUji['intent']) ? ' (kategori '.$labelKategori($hasilUji['intent']).')' : '' }},
                            tetapi data contoh gagal diambil sehingga jawaban belum dapat ditampilkan. Ini kegagalan pengambilan data, bukan kegagalan pengenalan pertanyaan oleh model.
                        </p>
                    @endif
                    <p class="text-xs font-semibold uppercase tracking-wide text-agritech-primary-700 mt-4">Jawaban chatbot</p>
                    <p class="text-sm text-slate-800 mt-1.5 whitespace-pre-line">{{ $rapikanJawaban($hasilUji['jawaban'] ?? '–') }}</p>
                    <p class="text-xs text-slate-500 mt-2">Berdasarkan data contoh akun pengujian{{ ! empty($hasilUji['run_id']) ? ' · model '.$hasilUji['run_id'] : '' }}.</p>
                    <details class="mt-3">
                        <summary class="text-xs font-semibold text-agritech-primary-700 cursor-pointer">Detail Hasil Pengujian</summary>
                        <dl class="text-xs text-slate-600 mt-2 space-y-1">
                            <div class="flex justify-between gap-4"><dt>Kategori pertanyaan</dt><dd class="font-medium text-right">{{ isset($hasilUji['intent']) ? $labelKategori($hasilUji['intent']).' ('.$hasilUji['intent'].')' : 'Tidak dikenali' }}</dd></div>
                            <div class="flex justify-between gap-4"><dt>Confidence</dt><dd class="font-medium tabular-nums">{{ isset($hasilUji['confidence']) ? $fmt4($hasilUji['confidence']) : '–' }}</dd></div>
                            @isset($hasilUji['similarity'])
                                <div class="flex justify-between gap-4"><dt>Similarity</dt><dd class="font-medium tabular-nums">{{ $fmt4($hasilUji['similarity']) }}</dd></div>
                            @endisset
                            <div class="flex justify-between gap-4"><dt>Sumber jawaban</dt><dd class="font-medium text-right">{{ $hasilUji['sumber'] ?? '–' }}</dd></div>
                            <div class="flex justify-between gap-4"><dt>Identitas riwayat</dt><dd class="font-medium text-right break-all">{{ $hasilUji['run_id'] ?? '–' }}</dd></div>
                            <div class="flex justify-between gap-4"><dt>Hash model</dt><dd class="font-medium text-right break-all">{{ isset($hasilUji['hash_model']) ? substr((string) $hasilUji['hash_model'], 0, 16).'…' : '–' }}</dd></div>
                        </dl>
                        <details class="mt-2">
                            <summary class="text-xs text-slate-500 cursor-pointer">Data teknis lengkap</summary>
                            <pre class="text-[11px] overflow-x-auto bg-white rounded-lg p-3 mt-1">{{ json_encode(array_diff_key($hasilUji, ['pertanyaan' => true, 'jawaban' => true]), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
                        </details>
                    </details>
                </div>
            @endif
            <p class="text-xs text-slate-500 mt-4">Pengujian ini tidak mengubah model yang sedang digunakan chatbot.</p>
        </div>
    </div>

    {{-- Modal detail evaluasi tiap riwayat --}}
    @foreach ($riwayat as $r)
        @php
            $metrik = is_array($r->metrik_json) ? $r->metrik_json : [];
            $ev = $metrik['validasi_pengembangan'] ?? null;
            $cv = $metrik['cv'] ?? null;
            $cvRata = $cv['rata_rata'] ?? null;
            $durasi = $metrik['waktu_detik'] ?? null;
            [$latihLabel, $latihWarna] = $labelLatih($r);
            [$pakaiLabel, $pakaiWarna] = $labelPenggunaan($r);
        @endphp
        <div id="detail-run-{{ $r->id }}" class="fixed inset-0 z-[70] hidden items-center justify-center p-4"
             role="dialog" aria-modal="true" aria-labelledby="judul-detail-{{ $r->id }}">
            <button type="button" data-tutup-modal class="absolute inset-0 bg-slate-900/50" aria-label="Tutup detail"></button>
            <div class="relative w-full max-w-3xl max-h-[92vh] overflow-y-auto bg-white rounded-2xl shadow-xl p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 id="judul-detail-{{ $r->id }}" class="font-semibold text-lg text-slate-900">Detail Pelatihan</h3>
                        <p class="text-sm text-slate-500 mt-0.5">
                            {{ $r->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }} WIB
                            · {{ $fmt($r->jumlah_efektif ?? (($r->jumlah_latih ?? 0) + ($r->jumlah_ood ?? 0))) }} data
                        </p>
                    </div>
                    <button type="button" data-tutup-modal class="text-slate-400 hover:text-slate-700 text-2xl leading-none" aria-label="Tutup">&times;</button>
                </div>

                <div class="flex flex-wrap gap-2 mt-4">
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold {{ $latihWarna }}">Pelatihan: {{ $latihLabel }}</span>
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold {{ $pakaiWarna }}">Penggunaan: {{ $pakaiLabel }}</span>
                    @if ($durasi !== null)
                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                            Durasi {{ number_format((float) $durasi, 2, ',', '.') }} detik
                        </span>
                    @endif
                </div>

                @if ($r->pesan)
                    <div class="mt-4 rounded-xl bg-slate-50 border border-slate-100 p-4 text-sm text-slate-700">
                        <p class="font-semibold text-slate-800">Keterangan</p>
                        <p class="mt-1 whitespace-pre-line">{{ $r->pesan }}</p>
                    </div>
                @endif

                <div class="mt-4 rounded-xl border border-slate-100 p-4 text-sm">
                    <p class="font-semibold text-slate-800">Hasil Pemeriksaan Kualitas</p>
                    @isset($penilaian[$r->id])
                        @if ($penilaian[$r->id]['boleh'] ?? false)
                            <p class="text-agritech-primary-800 mt-1">Model memenuhi pemeriksaan kualitas dan dapat digunakan setelah diuji.</p>
                        @else
                            <p class="text-red-700 mt-1">{{ $penilaian[$r->id]['alasan'] ?? 'Model belum memenuhi pemeriksaan kualitas.' }}</p>
                        @endif
                        @if (! empty($penilaian[$r->id]['pembanding']))
                            <p class="text-xs text-slate-500 mt-1.5">
                                Pembanding Macro F1 {{ $fmt4($penilaian[$r->id]['pembanding']['f1'] ?? null) }}
                                · toleransi penurunan {{ number_format($status->toleransiF1(), 2, ',', '.') }}
                            </p>
                        @endif
                    @else
                        <p class="text-slate-500 mt-1">Pemeriksaan kualitas tersedia setelah pelatihan berhasil.</p>
                    @endisset
                    <p class="text-xs text-slate-500 mt-1.5">
                        Macro F1 model ini <span class="tabular-nums font-medium">{{ $fmt4($r->f1_baru) }}</span>
                        · pembanding saat penggunaan <span class="tabular-nums font-medium">{{ $fmt4($r->f1_lama) }}</span>
                    </p>
                </div>

                @if ($ev)
                    <section class="mt-5">
                        <h4 class="font-semibold text-slate-900">Validasi Pengembangan</h4>
                        <p class="text-sm text-slate-500 mt-0.5">
                            Validasi pengembangan {{ $ev['n'] ?? '' }} baris. Hasil ini dipakai untuk membandingkan kualitas antar pelatihan,
                            dan berbeda dari validasi silang di bawah.
                        </p>
                        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mt-3">
                            @foreach ([
                                ['Accuracy', $ev['accuracy'] ?? null],
                                ['Precision', $ev['precision_macro'] ?? null],
                                ['Recall', $ev['recall_macro'] ?? null],
                                ['F1-score', $ev['f1_macro'] ?? null],
                                ['Macro F1', $ev['f1_macro'] ?? null],
                            ] as [$label, $nilai])
                                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 text-center">
                                    <p class="text-xs text-slate-500">{{ $label }}</p>
                                    <p class="font-bold tabular-nums mt-0.5">{{ $fmt4($nilai) }}</p>
                                </div>
                            @endforeach
                        </div>

                        @if (! empty($ev['per_kelas']))
                            <details class="mt-4" open>
                                <summary class="text-sm font-semibold text-agritech-primary-800 cursor-pointer">Metrik per Kategori</summary>
                                <div class="overflow-x-auto mt-2">
                                    <table class="w-full text-xs min-w-[560px]">
                                        <thead class="bg-slate-50 text-left text-slate-600">
                                            <tr><th class="px-3 py-2">Kategori</th><th class="px-3 py-2 text-right">Precision</th>
                                                <th class="px-3 py-2 text-right">Recall</th><th class="px-3 py-2 text-right">F1-score</th>
                                                <th class="px-3 py-2 text-right">Jumlah Data</th></tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-50">
                                            @foreach ($ev['per_kelas'] as $kategori => $m)
                                                <tr>
                                                    <td class="px-3 py-2">{{ $labelKategori($kategori) }} <span class="text-slate-400">({{ $kategori }})</span></td>
                                                    <td class="px-3 py-2 text-right tabular-nums">{{ $fmt4($m['precision'] ?? null) }}</td>
                                                    <td class="px-3 py-2 text-right tabular-nums">{{ $fmt4($m['recall'] ?? null) }}</td>
                                                    <td class="px-3 py-2 text-right tabular-nums">{{ $fmt4($m['f1'] ?? null) }}</td>
                                                    <td class="px-3 py-2 text-right tabular-nums">{{ $fmt($m['support'] ?? null) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        @endif

                        @if (! empty($ev['confusion_matrix']['matrix']))
                            <details class="mt-4">
                                <summary class="text-sm font-semibold text-agritech-primary-800 cursor-pointer">Confusion matrix</summary>
                                <div class="overflow-x-auto mt-2">
                                    <table class="text-[11px] border-collapse">
                                        <thead>
                                            <tr>
                                                <th class="border border-slate-100 bg-slate-50 px-2 py-1 text-left">Sebenarnya \ Prediksi</th>
                                                @foreach (($ev['confusion_matrix']['labels'] ?? []) as $label)
                                                    <th class="border border-slate-100 bg-slate-50 px-2 py-1">{{ $label }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($ev['confusion_matrix']['matrix'] as $i => $baris)
                                                <tr>
                                                    <th class="border border-slate-100 bg-slate-50 px-2 py-1 text-left font-medium">
                                                        {{ $ev['confusion_matrix']['labels'][$i] ?? $i }}
                                                    </th>
                                                    @foreach ($baris as $nilai)
                                                        <td class="border border-slate-100 px-2 py-1 text-center tabular-nums {{ $loop->index === $i && $nilai > 0 ? 'bg-agritech-primary-50 font-semibold' : '' }}">{{ $nilai }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1.5">label: {{ implode(', ', $ev['confusion_matrix']['labels'] ?? []) }}</p>
                            </details>
                        @endif
                    </section>
                @endif

                @if ($cvRata || ! empty($cv['per_fold']))
                    <section class="mt-6">
                        <h4 class="font-semibold text-slate-900">Validasi Silang</h4>
                        <p class="text-sm text-slate-500 mt-0.5">
                            Hasil pemeriksaan berulang pada data pelatihan berkelompok. Ini berbeda dari validasi pengembangan di atas.
                        </p>
                        @if ($cvRata)
                            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mt-3">
                                @foreach ([
                                    ['Accuracy rata-rata', $cvRata['accuracy'] ?? null],
                                    ['Precision rata-rata', $cvRata['precision_macro'] ?? null],
                                    ['Recall rata-rata', $cvRata['recall_macro'] ?? null],
                                    ['Macro F1 rata-rata', $cvRata['f1_macro'] ?? null],
                                ] as [$label, $nilai])
                                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 text-center">
                                        <p class="text-xs text-slate-500">{{ $label }}</p>
                                        <p class="font-bold tabular-nums mt-0.5">{{ $fmt4($nilai) }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @if (! empty($cv['per_fold']))
                            <div class="overflow-x-auto mt-3">
                                <table class="w-full text-xs min-w-[560px]">
                                    <thead class="bg-slate-50 text-left text-slate-600">
                                        <tr><th class="px-3 py-2">Bagian</th><th class="px-3 py-2 text-right">Data Latih</th>
                                            <th class="px-3 py-2 text-right">Data Pemeriksaan</th><th class="px-3 py-2 text-right">Accuracy</th>
                                            <th class="px-3 py-2 text-right">Macro F1</th><th class="px-3 py-2 text-right">Durasi</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-50">
                                        @foreach ($cv['per_fold'] as $fold)
                                            <tr>
                                                <td class="px-3 py-2">{{ $fold['fold'] ?? '–' }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ $fmt($fold['n_latih'] ?? null) }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ $fmt($fold['n_validasi'] ?? null) }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ $fmt4($fold['accuracy'] ?? null) }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ $fmt4($fold['f1_macro'] ?? null) }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ isset($fold['detik']) ? number_format((float) $fold['detik'], 2, ',', '.').' detik' : '–' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                @endif

                @unless ($ev || $cvRata)
                    <p class="text-sm text-slate-500 mt-5">Detail evaluasi belum tersedia untuk riwayat ini.</p>
                @endunless

                <details class="mt-6">
                    <summary class="text-xs font-semibold text-slate-500 cursor-pointer">Informasi teknis riwayat</summary>
                    <dl class="text-xs text-slate-500 mt-2 space-y-1 break-all">
                        <div><dt class="inline font-medium">Identitas riwayat:</dt> <dd class="inline">{{ $r->run_id ?? '–' }}</dd></div>
                        <div><dt class="inline font-medium">Hash model:</dt> <dd class="inline">{{ $r->hash_model ?? '–' }}</dd></div>
                        <div><dt class="inline font-medium">Sidik dataset:</dt> <dd class="inline">{{ $r->sidik_data ?? '–' }}</dd></div>
                        <div><dt class="inline font-medium">Data sesuai topik / di luar topik:</dt>
                            <dd class="inline">{{ $fmt($r->jumlah_latih) }} / {{ $fmt($r->jumlah_ood) }}</dd></div>
                    </dl>
                </details>
            </div>
        </div>
    @endforeach

    @if ($berjalan)
        <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            var url = @json(route('admin.latih-model.status', $berjalan));
            var INTERVAL = 3000, BATAS = 5 * 60 * 1000; // polling maks 5 menit
            var mulai = Date.now(), berjalan = false, timer = null, kontrol = null;
            function set(id, v) { var e = document.getElementById(id); if (e) e.textContent = v; }
            function tahapSederhana(tahap, status) {
                var t = String(tahap || '').toLowerCase();
                if (t.indexOf('simpan') !== -1) return 'Menyimpan hasil';
                if (t.indexOf('evaluasi') !== -1 || t.indexOf('validasi silang') !== -1
                    || t.indexOf('cv fold') !== -1) return 'Mengevaluasi model';
                if (t.indexOf('latih final') !== -1 || t.indexOf('melatih') !== -1) return 'Melatih model';
                if (t.indexOf('proses') !== -1 || t.indexOf('preprocess') !== -1) return 'Memproses pertanyaan';
                if (t.indexOf('selesai') !== -1) return 'Selesai';
                if (t.indexOf('gagal') !== -1) return 'Gagal';
                if (status === 'antre' || t.indexOf('antre') !== -1
                    || t.indexOf('memuat') !== -1 || t === '') return 'Menyiapkan data';
                return 'Memproses pertanyaan';
            }
            function statusSederhana(status) {
                return {antre: 'Sedang diproses', berjalan: 'Sedang diproses',
                        berhasil: 'Berhasil', selesai: 'Berhasil', gagal: 'Gagal'}[status] || status;
            }
            function penggunaanSederhana(status) {
                return {'menunggu-verifikasi': 'Menunggu verifikasi',
                        'proses-aktivasi': 'Menunggu verifikasi',
                        'diaktifkan': 'Aktif',
                        'ditolak-gerbang': 'Tidak memenuhi kualitas',
                        'ditolak-kelas-berbeda': 'Tidak memenuhi kualitas',
                        'gagal-rollback': 'Gagal digunakan',
                        'gagal-aktivasi': 'Gagal digunakan',
                        'belum': 'Belum digunakan'}[status] || 'Belum digunakan';
            }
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
                    // Status jujur: belum pasti; tombol Periksa Status manual
                    // di tabel riwayat tetap tersedia untuk admin.
                    berhenti('Status belum pasti setelah 5 menit — gunakan tombol Periksa Status pada riwayat di bawah.');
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
                        set('latih-status', statusSederhana(d.latih_status));
                        set('latih-progres', (d.progres || 0) + '%');
                        set('latih-tahap', tahapSederhana(d.tahap, d.latih_status));
                        set('latih-aktivasi', penggunaanSederhana(d.aktivasi_status));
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

    <script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        // Hasil pengujian hanya berlaku untuk run_id yang menghasilkannya.
        // Mengganti kandidat (dropdown atau tombol kandidat lain) harus
        // menyembunyikan jawaban + detail lama agar tidak tampil seolah
        // berasal dari kandidat yang baru dipilih. Memilih kandidat yang
        // sama mempertahankan jawaban yang benar sesudah pengujian.
        function bersihkanHasilUji(runBaru) {
            var hasil = document.getElementById('hasil-uji');
            if (hasil && hasil.dataset.runId !== String(runBaru || '')) {
                hasil.remove();
                var status = document.getElementById('status-uji');
                if (status) status.classList.add('hidden');
            }
        }
        function bukaModal(id) {
            var modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            var fokus = modal.querySelector('textarea, select, input, button:not([data-tutup-modal])');
            if (fokus) fokus.focus();
        }
        function tutupModal(modal) {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        document.addEventListener('click', function (e) {
            var pembuka = e.target.closest('[data-buka-modal]');
            if (pembuka) {
                if (pembuka.dataset.ujiRun) {
                    var pilihan = document.getElementById('uji-run-id');
                    var identitas = document.getElementById('identitas-uji');
                    bersihkanHasilUji(pembuka.dataset.ujiRun);
                    if (pilihan) pilihan.value = pembuka.dataset.ujiRun;
                    if (identitas && pembuka.dataset.ujiIdentitas) {
                        identitas.textContent = pembuka.dataset.ujiIdentitas;
                    }
                }
                bukaModal(pembuka.dataset.bukaModal);
                return;
            }
            var penutup = e.target.closest('[data-tutup-modal]');
            if (penutup) {
                tutupModal(penutup.closest('[role="dialog"]'));
                return;
            }
            var salin = e.target.closest('[data-salin]');
            if (salin && navigator.clipboard) {
                navigator.clipboard.writeText(salin.dataset.salin).then(function () {
                    var lama = salin.textContent;
                    salin.textContent = 'Tersalin';
                    setTimeout(function () { salin.textContent = lama; }, 1600);
                });
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            document.querySelectorAll('[role="dialog"].flex').forEach(tutupModal);
        });

        // Konfirmasi pelatihan memakai modal; tanpa JavaScript, atribut
        // data-confirm pada form tetap memberi konfirmasi bawaan browser.
        var formLatih = document.getElementById('form-latih-model');
        if (formLatih) {
            formLatih.addEventListener('submit', function (e) {
                e.preventDefault();
                bukaModal('modal-konfirmasi-latih');
            });
            var mulai = document.getElementById('tombol-mulai-pelatihan');
            if (mulai) {
                mulai.addEventListener('click', function () {
                    mulai.disabled = true;
                    mulai.textContent = 'Memulai…';
                    formLatih.submit();
                });
            }
        }

        var pilihanUji = document.getElementById('uji-run-id');
        if (pilihanUji) {
            pilihanUji.addEventListener('change', function () {
                bersihkanHasilUji(pilihanUji.value);
                var opsi = pilihanUji.options[pilihanUji.selectedIndex];
                var identitas = document.getElementById('identitas-uji');
                if (identitas) {
                    identitas.textContent = opsi && opsi.dataset.identitas
                        ? opsi.dataset.identitas
                        : 'Pilih model hasil pelatihan yang ingin diuji.';
                }
            });
            if (pilihanUji.value) pilihanUji.dispatchEvent(new Event('change'));
        }
        var formUji = document.getElementById('form-uji-chatbot');
        if (formUji) {
            formUji.addEventListener('submit', function () {
                var status = document.getElementById('status-uji');
                var tombol = document.getElementById('tombol-kirim-uji');
                if (status) status.classList.remove('hidden');
                if (tombol) { tombol.disabled = true; tombol.textContent = 'Mengirim…'; }
            });
        }
        var modalUji = document.getElementById('modal-uji-chatbot');
        if (modalUji && modalUji.dataset.bukaOtomatis === '1') {
            bukaModal('modal-uji-chatbot');
        }
    })();
    </script>
</x-admin-layout>
