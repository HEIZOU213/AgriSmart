<x-portal-layout portalName="Pembibitan" pageTitle="Riwayat Perkembangan Bibit" :menuItems="$menuItems">
<div class="mb-5">
    <h2 class="text-lg font-bold text-slate-800">Riwayat Perkembangan Bibit</h2>
    <p class="text-sm text-slate-500">Detail, grafik pertumbuhan, timeline perkembangan, dan aktivitas per bibit berdasarkan catatan Audit Trail</p>
</div>

{{-- Filter Pilih Bibit & Rentang Tanggal --}}
<form method="GET" action="{{ route('portal.pembibitan.riwayat.index') }}" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-5">
            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Pilih Bibit</label>
            <select name="bibit_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold text-slate-800 bg-white">
                <option value="">Semua Bibit (Tampilkan Per-Bibit)</option>
                @foreach($bibitList as $b)
                    <option value="{{ $b->id }}" {{ ($selectedBibitId === $b->id) ? 'selected' : '' }}>
                        {{ $b->kode_bibit }} - {{ $b->nama_varietas }} ({{ ucfirst(str_replace('_', ' ', $b->status)) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari Tanggal</label>
            <input type="date" name="dari_tanggal" value="{{ $dariTanggal ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm text-slate-700">
        </div>
        <div class="md:col-span-3">
            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
            <input type="date" name="sampai_tanggal" value="{{ $sampaiTanggal ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm text-slate-700">
        </div>
        <div class="md:col-span-1 flex gap-2">
            <button type="submit" class="w-full py-2.5 px-4 bg-green-600 hover:bg-green-700 text-white text-sm font-bold rounded-xl transition-colors shadow-sm">
                Filter
            </button>
        </div>
    </div>
    @if($selectedBibitId || $dariTanggal || $sampaiTanggal)
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500">Menampilkan {{ $bibitItems->count() }} bibit sesuai filter.</span>
            <a href="{{ route('portal.pembibitan.riwayat.index') }}" class="font-bold text-green-700 hover:underline">Tampilkan Semua Bibit</a>
        </div>
    @endif
</form>

@if($bibitItems->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-10 text-center text-slate-500">
        Belum ada data bibit untuk ditampilkan riwayat perkembangannya.
        <a href="{{ route('portal.pembibitan.bibit.create') }}" class="text-green-600 font-bold hover:underline ml-1">Tambah Bibit</a>
    </div>
@else
    <div class="space-y-8">
        @foreach($bibitItems as $itemData)
            @php
                /** @var \App\Models\Bibit $bibit */
                $bibit = $itemData['bibit'];
                $chartData = $itemData['chartData'];
                $summary = $chartData['summary'] ?? [];
                $timelinePerkembangan = $itemData['timelinePerkembangan'];
                $aktivitasDilakukan = $itemData['aktivitasDilakukan'];
                $latestMonitoring = $itemData['latestMonitoring'];
                $latestOkulasi = $itemData['latestOkulasi'];
                $statusBadge = [
                    'aktif'      => 'bg-green-100 text-green-700',
                    'perawatan'  => 'bg-amber-100 text-amber-700',
                    'siap_tanam' => 'bg-blue-100 text-blue-700',
                    'mati'       => 'bg-red-100 text-red-700',
                    'ditanam'    => 'bg-emerald-100 text-emerald-800',
                ][$bibit->status] ?? 'bg-slate-100 text-slate-600';
            @endphp

            <section class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                {{-- Header Per-Bibit --}}
                <div class="px-6 py-4 bg-gradient-to-r from-emerald-50 via-green-50/60 to-white border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="px-3 py-1 rounded-xl bg-emerald-700 text-white font-mono text-xs font-extrabold tracking-wide shadow-sm">
                            {{ $bibit->kode_bibit }}
                        </span>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">{{ $bibit->nama_varietas }}</h3>
                            <p class="text-xs text-slate-500">
                                Semai: {{ $bibit->tanggal_semai?->format('d M Y') ?? '-' }}
                                @if($bibit->asal_benih) &bull; {{ $bibit->asal_benih }} @endif
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold capitalize {{ $statusBadge }}">
                            {{ $bibit->status === 'ditanam' ? 'Sudah Ditanam' : str_replace('_', ' ', $bibit->status) }}
                        </span>
                        @if($selectedBibitId !== $bibit->id)
                            <a href="{{ route('portal.pembibitan.riwayat.index', ['bibit_id' => $bibit->id, 'dari_tanggal' => $dariTanggal, 'sampai_tanggal' => $sampaiTanggal]) }}"
                               class="px-3 py-1.5 bg-white border border-slate-200 hover:border-green-500 text-slate-700 hover:text-green-700 rounded-xl text-xs font-bold transition">
                                Fokus Bibit Ini
                            </a>
                        @endif
                        @if($latestMonitoring)
                            <a href="{{ route('portal.pembibitan.monitoring.edit', $latestMonitoring) }}" class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white rounded-xl text-xs font-bold transition shadow-sm">
                                Update Kondisi
                            </a>
                        @else
                            <a href="{{ route('portal.pembibitan.monitoring.create', ['bibit_id' => $bibit->id]) }}" class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white rounded-xl text-xs font-bold transition shadow-sm">
                                + Catat Kondisi
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Peringatan Anomali (jika masih ada di data lama) --}}
                @if(!empty($chartData['anomalies']))
                    <div class="mx-6 mt-5 p-4 bg-amber-50 border border-amber-200 rounded-2xl text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-sm">Terdeteksi Potensi Anomali pada Riwayat Pengukuran</p>
                            <p class="mt-0.5">{{ collect($chartData['anomalies'])->pluck('reason')->implode(' | ') }}</p>
                        </div>
                        @if($latestMonitoring)
                            <a href="{{ route('portal.pembibitan.monitoring.edit', $latestMonitoring) }}" class="px-3.5 py-2 bg-amber-600 text-white rounded-xl font-bold whitespace-nowrap hover:bg-amber-700 transition">
                                Koreksi Data
                            </a>
                        @endif
                    </div>
                @endif

                <div class="p-6 space-y-6">
                    {{-- BARIS 1: DETAIL BIBIT (KIRI) + GRAFIK PERTUMBUHAN SMOOTH (KANAN) --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                        {{-- Detail Bibit --}}
                        <div class="lg:col-span-4 bg-slate-50/70 rounded-2xl border border-slate-100 p-5 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-sm font-extrabold text-slate-800 uppercase tracking-wider">Detail Bibit</h4>
                                    <a href="{{ route('portal.pembibitan.bibit.edit', $bibit) }}" class="text-xs font-bold text-green-700 hover:underline">Edit Bibit</a>
                                </div>

                                {{-- Foto Bibit (Sesuai Gambar 3.17 Proposal) --}}
                                <div class="mb-4 h-36 rounded-xl overflow-hidden bg-gradient-to-br from-emerald-50 to-green-100 border border-emerald-100 flex items-center justify-center">
                                    @if($bibit->foto_bibit)
                                        <img src="{{ asset('storage/' . $bibit->foto_bibit) }}" alt="{{ $bibit->kode_bibit }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="text-center px-3">
                                            <svg class="w-10 h-10 text-emerald-500/70 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                                            <span class="text-[11px] font-bold text-emerald-800/70">{{ $bibit->kode_bibit }}</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="space-y-2 text-xs">
                                    <div class="flex justify-between py-1 border-b border-slate-200/60">
                                        <span class="text-slate-500">Kode Bibit</span>
                                        <span class="font-mono font-bold text-slate-800">{{ $bibit->kode_bibit }}</span>
                                    </div>
                                    <div class="flex justify-between py-1 border-b border-slate-200/60">
                                        <span class="text-slate-500">Varietas</span>
                                        <span class="font-bold text-slate-800">{{ $bibit->nama_varietas }}</span>
                                    </div>
                                    <div class="flex justify-between py-1 border-b border-slate-200/60">
                                        <span class="text-slate-500">Tanggal Semai</span>
                                        <span class="font-semibold text-slate-700">{{ $bibit->tanggal_semai?->format('d M Y') ?? '-' }}</span>
                                    </div>
                                    <div class="flex justify-between py-1 border-b border-slate-200/60">
                                        <span class="text-slate-500">Kondisi Terakhir</span>
                                        <span class="font-bold text-emerald-700 capitalize">{{ str_replace('_', ' ', $bibit->kondisi) }}</span>
                                    </div>
                                    <div class="flex justify-between py-1 border-b border-slate-200/60">
                                        <span class="text-slate-500">Tinggi Terakhir</span>
                                        <span class="font-bold text-slate-800">{{ $latestMonitoring && $latestMonitoring->tinggi_cm !== null ? $latestMonitoring->tinggi_cm . ' cm' : '-' }}</span>
                                    </div>
                                    <div class="flex justify-between py-1 border-b border-slate-200/60">
                                        <span class="text-slate-500">Jumlah Daun Terakhir</span>
                                        <span class="font-bold text-slate-800">{{ $latestMonitoring && $latestMonitoring->jumlah_daun !== null ? $latestMonitoring->jumlah_daun . ' helai' : '-' }}</span>
                                    </div>
                                    @if($latestOkulasi)
                                        <div class="flex justify-between py-1">
                                            <span class="text-slate-500">Okulasi Terakhir</span>
                                            <span class="font-bold text-teal-700 capitalize">{{ $latestOkulasi->status_okulasi }} ({{ $latestOkulasi->batang_atas }})</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Ringkasan Laju Pertumbuhan (Bab 2.2.6) --}}
                            @if(($summary['total_titik'] ?? 0) >= 1)
                                <div class="mt-4 pt-3 border-t border-slate-200/70 grid grid-cols-2 gap-2">
                                    <div class="bg-white rounded-xl p-2.5 border border-emerald-100">
                                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Laju Tinggi</span>
                                        @if($summary['selisih_tinggi'] !== null)
                                            <span class="text-xs font-extrabold {{ $summary['selisih_tinggi'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                                                {{ $summary['selisih_tinggi'] >= 0 ? '+' : '' }}{{ $summary['selisih_tinggi'] }} cm
                                            </span>
                                            @if($summary['persen_tinggi'] !== null)
                                                <span class="text-[10px] font-bold text-emerald-600 block">({{ $summary['persen_tinggi'] >= 0 ? '+' : '' }}{{ $summary['persen_tinggi'] }}%)</span>
                                            @endif
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </div>
                                    <div class="bg-white rounded-xl p-2.5 border border-teal-100">
                                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Laju Daun</span>
                                        @if($summary['selisih_daun'] !== null)
                                            <span class="text-xs font-extrabold {{ $summary['selisih_daun'] >= 0 ? 'text-teal-700' : 'text-red-600' }}">
                                                {{ $summary['selisih_daun'] >= 0 ? '+' : '' }}{{ $summary['selisih_daun'] }} helai
                                            </span>
                                            @if($summary['persen_daun'] !== null)
                                                <span class="text-[10px] font-bold text-teal-600 block">({{ $summary['persen_daun'] >= 0 ? '+' : '' }}{{ $summary['persen_daun'] }}%)</span>
                                            @endif
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Grafik Pertumbuhan Smooth & Jelas --}}
                        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-100 p-5 flex flex-col justify-between">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                <div>
                                    <h4 class="text-sm font-extrabold text-slate-800 uppercase tracking-wider">Grafik Pertumbuhan Bibit</h4>
                                    <p class="text-xs text-slate-500">Kurva perkembangan tinggi (cm) dan jumlah daun (helai) tervalidasi dari Audit Trail</p>
                                </div>
                                @if(($chartData['corrected_count'] ?? 0) > 0)
                                    <span class="px-2.5 py-1 bg-blue-50 text-blue-700 rounded-full text-[11px] font-bold">
                                        {{ $chartData['corrected_count'] }} titik terkoreksi
                                    </span>
                                @endif
                            </div>

                            @if(empty($chartData['labels']))
                                <div class="flex-1 flex items-center justify-center py-14 text-center text-slate-400 text-xs bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                                    Belum ada data pengukuran pertumbuhan pada rentang waktu ini.
                                </div>
                            @else
                                <div class="relative h-72 w-full">
                                    <canvas id="growthChart-{{ $bibit->id }}"></canvas>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-3">
                                    Arahkan kursor ke titik grafik untuk melihat detail ukuran dan pertambahan tiap periode pengukuran.
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- BARIS 2: TIMELINE PERKEMBANGAN (KHUSUS PERTUMBUHAN) vs AKTIVITAS YANG DILAKUKAN (OKULASI, JADWAL, DATA BIBIT) --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        {{-- Timeline Perkembangan Bibit (HANYA Kondisi Pertumbuhan) --}}
                        <div class="lg:col-span-7 bg-slate-50/50 rounded-2xl border border-slate-100 p-5">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h4 class="text-sm font-extrabold text-slate-800 uppercase tracking-wider">Timeline Perkembangan Bibit</h4>
                                    <p class="text-xs text-slate-500">Khusus catatan pertumbuhan fisik (tinggi, jumlah daun, & kondisi) dari waktu ke waktu</p>
                                </div>
                                <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded-full text-[11px] font-bold">
                                    {{ $timelinePerkembangan->count() }} Catatan
                                </span>
                            </div>

                            @if($timelinePerkembangan->isEmpty())
                                <div class="py-10 text-center text-slate-400 text-xs bg-white rounded-xl border border-dashed border-slate-200">
                                    Belum ada catatan perkembangan pertumbuhan bibit pada rentang waktu ini.
                                </div>
                            @else
                                <div class="relative pl-6 border-l-2 border-emerald-200 space-y-4">
                                    @foreach($timelinePerkembangan as $log)
                                        @php
                                            $payload = is_array($log->data_baru) ? $log->data_baru : (is_array($log->data_lama) ? $log->data_lama : []);
                                            $changes = $log->changed_fields;
                                            $actBadge = match($log->jenis_aktivitas) {
                                                'INSERT' => 'bg-emerald-100 text-emerald-700',
                                                'UPDATE' => 'bg-blue-100 text-blue-700',
                                                'DELETE' => 'bg-red-100 text-red-700',
                                                default  => 'bg-slate-100 text-slate-600',
                                            };
                                            $tglUkur = isset($payload['tanggal']) ? \Carbon\Carbon::parse($payload['tanggal'])->translatedFormat('d M Y') : null;
                                        @endphp
                                        <div class="relative">
                                            <span class="absolute -left-[31px] top-2 w-3.5 h-3.5 rounded-full {{ $log->jenis_aktivitas === 'DELETE' ? 'bg-red-500' : 'bg-emerald-500' }} ring-4 ring-white"></span>
                                            <div class="bg-white border border-slate-200/80 rounded-xl p-4 shadow-sm">
                                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                                    <div>
                                                        <span class="text-xs font-extrabold text-slate-800">
                                                            {{ $tglUkur ? 'Pengukuran ' . $tglUkur : 'Pencatatan Kondisi' }}
                                                        </span>
                                                        <span class="block text-[11px] text-slate-400">
                                                            Dicatat {{ $log->waktu_aktivitas?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                                            @if($log->user) &bull; oleh <strong class="text-slate-600">{{ $log->user->name }}</strong> @endif
                                                        </span>
                                                    </div>
                                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $actBadge }}">
                                                        {{ $log->jenis_aktivitas === 'INSERT' ? 'Pencatatan Awal' : ($log->jenis_aktivitas === 'UPDATE' ? 'Pembaruan' : 'Dihapus') }}
                                                    </span>
                                                </div>

                                                <div class="grid grid-cols-3 gap-2.5 bg-slate-50 rounded-lg p-2.5 border border-slate-100 text-xs">
                                                    <div>
                                                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Tinggi Bibit</span>
                                                        <span class="font-extrabold text-slate-800">{{ isset($payload['tinggi_cm']) && $payload['tinggi_cm'] !== null ? $payload['tinggi_cm'] . ' cm' : '-' }}</span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Jumlah Daun</span>
                                                        <span class="font-extrabold text-slate-800">{{ isset($payload['jumlah_daun']) && $payload['jumlah_daun'] !== null ? $payload['jumlah_daun'] . ' helai' : '-' }}</span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Kondisi</span>
                                                        <span class="font-extrabold text-emerald-700 capitalize">{{ str_replace('_', ' ', $payload['kondisi'] ?? '-') }}</span>
                                                    </div>
                                                </div>

                                                @if(!empty($payload['catatan']))
                                                    <p class="text-xs text-slate-600 mt-2 italic">"{{ $payload['catatan'] }}"</p>
                                                @endif

                                                @if($log->jenis_aktivitas === 'UPDATE' && !empty($changes))
                                                    <div class="mt-2.5 pt-2 border-t border-slate-100 space-y-1">
                                                        <p class="text-[10px] font-bold text-blue-700 uppercase">Perubahan dari Kondisi Sebelumnya:</p>
                                                        @foreach($changes as $field => $diff)
                                                            <p class="text-[11px] text-slate-600">
                                                                <span class="font-semibold">{{ str_replace('_', ' ', $field) }}:</span>
                                                                <span class="line-through text-red-500">{{ $diff['old'] ?? 'kosong' }}</span>
                                                                &rarr;
                                                                <span class="font-bold text-emerald-700">{{ $diff['new'] ?? 'kosong' }}</span>
                                                            </p>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Aktivitas yang Dilakukan (Terpisah: Data Bibit, Hasil Okulasi, Jadwal Perawatan) --}}
                        <div class="lg:col-span-5 bg-slate-50/50 rounded-2xl border border-slate-100 p-5">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h4 class="text-sm font-extrabold text-slate-800 uppercase tracking-wider">Aktivitas yang Dilakukan</h4>
                                    <p class="text-xs text-slate-500">Riwayat okulasi, perawatan, & perubahan data bibit</p>
                                </div>
                                <span class="px-2.5 py-1 bg-slate-200 text-slate-700 rounded-full text-[11px] font-bold">
                                    {{ $aktivitasDilakukan->count() }} Aktivitas
                                </span>
                            </div>

                            @if($aktivitasDilakukan->isEmpty())
                                <div class="py-10 text-center text-slate-400 text-xs bg-white rounded-xl border border-dashed border-slate-200">
                                    Belum ada aktivitas okulasi, jadwal perawatan, atau perubahan data bibit pada rentang waktu ini.
                                </div>
                            @else
                                <div class="space-y-3 max-h-[540px] overflow-y-auto pr-1">
                                    @foreach($aktivitasDilakukan as $act)
                                        @php
                                            $actPayload = is_array($act->data_baru) ? $act->data_baru : (is_array($act->data_lama) ? $act->data_lama : []);
                                            $actChanges = $act->changed_fields;
                                            $modulBadge = match($act->modul) {
                                                'hasil_okulasi'    => 'bg-teal-100 text-teal-800',
                                                'jadwal_perawatan' => 'bg-amber-100 text-amber-800',
                                                default            => 'bg-green-100 text-green-800',
                                            };
                                            $jenisBadge = match($act->jenis_aktivitas) {
                                                'INSERT' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                                'UPDATE' => 'bg-blue-50 text-blue-700 border border-blue-200',
                                                'DELETE' => 'bg-red-50 text-red-700 border border-red-200',
                                                default  => 'bg-slate-50 text-slate-600',
                                            };
                                        @endphp
                                        <div class="bg-white border border-slate-200/80 rounded-xl p-3.5 shadow-sm text-xs">
                                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                                <span class="px-2 py-0.5 rounded-md font-bold text-[10px] {{ $modulBadge }}">{{ $act->modul_label }}</span>
                                                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ $jenisBadge }}">{{ $act->jenis_aktivitas }}</span>
                                            </div>

                                            @if($act->modul === 'hasil_okulasi' && is_array($actPayload))
                                                <p class="font-semibold text-slate-800">
                                                    {{ $actPayload['batang_bawah'] ?? '-' }} + {{ $actPayload['batang_atas'] ?? '-' }}
                                                </p>
                                                <p class="text-[11px] text-slate-500 mt-0.5">
                                                    Status: <strong class="capitalize text-teal-700">{{ $actPayload['status_okulasi'] ?? '-' }}</strong>
                                                    @if(!empty($actPayload['tanggal_okulasi']))
                                                        &bull; Tgl Okulasi: {{ \Carbon\Carbon::parse($actPayload['tanggal_okulasi'])->format('d M Y') }}
                                                    @endif
                                                </p>
                                            @elseif($act->modul === 'jadwal_perawatan' && is_array($actPayload))
                                                <p class="font-semibold text-slate-800">{{ $actPayload['jenis_perawatan'] ?? '-' }}</p>
                                                <p class="text-[11px] text-slate-500 mt-0.5">
                                                    Status: <strong class="capitalize text-amber-700">{{ $actPayload['status'] ?? '-' }}</strong>
                                                    @if(!empty($actPayload['tanggal_jadwal']))
                                                        &bull; Jadwal: {{ \Carbon\Carbon::parse($actPayload['tanggal_jadwal'])->format('d M Y') }}
                                                    @endif
                                                </p>
                                            @else
                                                <p class="text-slate-700 font-medium">{{ $act->keterangan }}</p>
                                            @endif

                                            @if($act->jenis_aktivitas === 'UPDATE' && !empty($actChanges))
                                                <div class="mt-2 pt-1.5 border-t border-slate-100 space-y-0.5 text-[11px] text-slate-500">
                                                    @foreach($actChanges as $field => $diff)
                                                        <p>
                                                            <span class="font-semibold">{{ str_replace('_', ' ', $field) }}:</span>
                                                            <span class="line-through text-red-500">{{ $diff['old'] ?? 'kosong' }}</span> &rarr;
                                                            <span class="font-bold text-emerald-700">{{ $diff['new'] ?? 'kosong' }}</span>
                                                        </p>
                                                    @endforeach
                                                </div>
                                            @endif

                                            <div class="mt-2 text-[10px] text-slate-400">
                                                {{ $act->waktu_aktivitas?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                                @if($act->user) &bull; {{ $act->user->name }} @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    <div class="mt-6">{{ $paginatedBibit->links() }}</div>
@endif

@php
    $chartsPayload = $bibitItems->map(fn ($item) => [
        'id'     => $item['bibit']->id,
        'labels' => $item['chartData']['labels'] ?? [],
        'tinggi' => $item['chartData']['tinggi'] ?? [],
        'daun'   => $item['chartData']['daun'] ?? [],
        'points' => collect($item['chartData']['points'] ?? [])->map(fn ($p) => [
            'kondisi'      => str_replace('_', ' ', (string) ($p['kondisi'] ?? '-')),
            'delta_tinggi' => $p['delta_tinggi'] ?? null,
            'delta_daun'   => $p['delta_daun'] ?? null,
        ])->values(),
    ])->filter(fn ($c) => !empty($c['labels']))->values();
@endphp

@if($chartsPayload->isNotEmpty())
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.js" integrity="sha384-G436+Z2nlA8+PNoeRvWdxKbvOf8E/y+lYxqht2iBwNHTQDV5CJr3+AGVj8fGZi5t" crossorigin="anonymous"></script>
<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    const charts = @json($chartsPayload);

    charts.forEach((cfg) => {
        const canvas = document.getElementById('growthChart-' + cfg.id);
        if (!canvas) return;
        const ctx = canvas.getContext('2d');

        const gradTinggi = ctx.createLinearGradient(0, 0, 0, 260);
        gradTinggi.addColorStop(0, 'rgba(22, 163, 74, 0.28)');
        gradTinggi.addColorStop(1, 'rgba(22, 163, 74, 0.01)');

        const gradDaun = ctx.createLinearGradient(0, 0, 0, 260);
        gradDaun.addColorStop(0, 'rgba(13, 148, 136, 0.16)');
        gradDaun.addColorStop(1, 'rgba(13, 148, 136, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: cfg.labels,
                datasets: [
                    {
                        label: 'Tinggi Bibit (cm)',
                        data: cfg.tinggi,
                        borderColor: '#16a34a',
                        backgroundColor: gradTinggi,
                        borderWidth: 3,
                        cubicInterpolationMode: 'monotone',
                        tension: 0.42,
                        fill: true,
                        spanGaps: true,
                        pointRadius: 5,
                        pointHoverRadius: 8,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#16a34a',
                        pointBorderWidth: 2.5,
                        yAxisID: 'y',
                    },
                    {
                        label: 'Jumlah Daun (helai)',
                        data: cfg.daun,
                        borderColor: '#0d9488',
                        backgroundColor: gradDaun,
                        borderWidth: 2.5,
                        cubicInterpolationMode: 'monotone',
                        tension: 0.42,
                        fill: true,
                        spanGaps: true,
                        pointRadius: 5,
                        pointHoverRadius: 8,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#0d9488',
                        pointBorderWidth: 2.5,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: { usePointStyle: true, boxWidth: 10, padding: 14, font: { size: 11, weight: 'bold' } }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.92)',
                        padding: 12,
                        cornerRadius: 10,
                        titleFont: { size: 12, weight: 'bold' },
                        bodyFont: { size: 11 },
                        callbacks: {
                            afterBody: function(items) {
                                if (!items.length) return '';
                                const idx = items[0].dataIndex;
                                const pt = cfg.points[idx];
                                if (!pt) return '';
                                const lines = [];
                                if (pt.delta_tinggi !== null) {
                                    const s = pt.delta_tinggi >= 0 ? '+' + pt.delta_tinggi : pt.delta_tinggi;
                                    lines.push(`Perubahan Tinggi: ${s} cm`);
                                }
                                if (pt.delta_daun !== null) {
                                    const s = pt.delta_daun >= 0 ? '+' + pt.delta_daun : pt.delta_daun;
                                    lines.push(`Perubahan Daun: ${s} helai`);
                                }
                                lines.push(`Kondisi: ${pt.kondisi}`);
                                return lines;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 }, color: '#64748b' }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        beginAtZero: true,
                        grace: '15%',
                        grid: { color: 'rgba(148, 163, 184, 0.16)', borderDash: [4, 4] },
                        ticks: { font: { size: 11 }, color: '#15803d' },
                        title: { display: true, text: 'Tinggi (cm)', font: { size: 11, weight: 'bold' }, color: '#15803d' }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        beginAtZero: true,
                        grace: '15%',
                        grid: { drawOnChartArea: false },
                        ticks: { precision: 0, font: { size: 11 }, color: '#0f766e' },
                        title: { display: true, text: 'Daun (helai)', font: { size: 11, weight: 'bold' }, color: '#0f766e' }
                    }
                }
            }
        });
    });
})();
</script>
@endpush
@endif
</x-portal-layout>
