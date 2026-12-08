<x-portal-layout portalName="Pembibitan" pageTitle="Riwayat Perkembangan Bibit" :menuItems="$menuItems">
<div class="mb-5">
    <h2 class="text-lg font-bold text-slate-800">Riwayat Perkembangan Bibit</h2>
    <p class="text-sm text-slate-500">Pantau perkembangan bibit durian dari waktu ke waktu berdasarkan catatan perubahan pada Audit Trail</p>
</div>

{{-- Filter Pilih Bibit & Rentang Tanggal (Sesuai Gambar 3.16 Proposal) --}}
<form method="GET" action="{{ route('portal.pembibitan.riwayat.index') }}" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-5">
            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Pilih Bibit</label>
            <select name="bibit_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-green-500 outline-none text-sm font-semibold text-slate-800 bg-white">
                @forelse($bibitList as $b)
                    <option value="{{ $b->id }}" {{ ($selectedBibit && $selectedBibit->id === $b->id) ? 'selected' : '' }}>
                        {{ $b->kode_bibit }} - {{ $b->nama_varietas }} ({{ ucfirst(str_replace('_', ' ', $b->status)) }})
                    </option>
                @empty
                    <option value="">Belum ada data bibit</option>
                @endforelse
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
</form>

@if(!$selectedBibit)
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-10 text-center text-slate-500">
        Belum ada data bibit untuk ditampilkan riwayat perkembangannya.
        <a href="{{ route('portal.pembibitan.bibit.create') }}" class="text-green-600 font-bold hover:underline ml-1">Tambah Bibit</a>
    </div>
@else
    {{-- Peringatan jika ada anomali data yang masih aktif di grafik --}}
    @if(!empty($chartData['anomalies']))
        <div class="mb-5 p-4 bg-amber-50 border border-amber-200 rounded-2xl text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="font-bold text-sm">Terdeteksi Potensi Anomali Input pada Grafik</p>
                <p class="mt-0.5">{{ collect($chartData['anomalies'])->pluck('reason')->implode(' | ') }}</p>
            </div>
            <a href="{{ route('portal.pembibitan.monitoring.index') }}" class="px-3.5 py-2 bg-amber-600 text-white rounded-xl font-bold whitespace-nowrap hover:bg-amber-700 transition">
                Koreksi Data
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- KOLOM KIRI: TIMELINE RIWAYAT DARI AUDIT TRAIL (7 cols) --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800">Timeline Riwayat Perkembangan</h3>
                    <p class="text-xs text-slate-500">Seluruh jejak perubahan data bibit {{ $selectedBibit->kode_bibit }} dari Audit Trail</p>
                </div>
                @if(($chartData['corrected_count'] ?? 0) > 0)
                    <span class="px-2.5 py-1 bg-blue-50 text-blue-700 rounded-full text-[11px] font-bold">
                        {{ $chartData['corrected_count'] }} titik pernah dikoreksi
                    </span>
                @endif
            </div>

            @if($timeline->isEmpty())
                <div class="py-10 text-center text-slate-400 text-sm">
                    Belum ada catatan perubahan di Audit Trail untuk rentang waktu ini.
                </div>
            @else
                <div class="relative pl-6 border-l-2 border-green-100 space-y-5">
                    @foreach($timeline as $item)
                        @php
                            $dotColor = match($item->modul) {
                                'kondisi_pertumbuhan' => 'bg-emerald-500',
                                'hasil_okulasi'       => 'bg-teal-500',
                                'jadwal_perawatan'    => 'bg-amber-500',
                                default               => 'bg-green-600',
                            };
                            $actBadge = match($item->jenis_aktivitas) {
                                'INSERT' => 'bg-emerald-100 text-emerald-700',
                                'UPDATE' => 'bg-blue-100 text-blue-700',
                                'DELETE' => 'bg-red-100 text-red-700',
                                default  => 'bg-slate-100 text-slate-600',
                            };
                            $payload = $item->data_baru ?? $item->data_lama ?? [];
                            $changes = $item->changed_fields;
                        @endphp
                        <div class="relative">
                            <span class="absolute -left-[31px] top-1.5 w-3.5 h-3.5 rounded-full {{ $dotColor }} ring-4 ring-white"></span>
                            <div class="bg-slate-50/80 border border-slate-100 rounded-xl p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                    <span class="text-[11px] font-semibold text-slate-400">
                                        {{ $item->waktu_aktivitas?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                        @if($item->user) &bull; oleh <strong class="text-slate-600">{{ $item->user->name }}</strong> @endif
                                    </span>
                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $actBadge }}">
                                        {{ $item->jenis_aktivitas }}
                                    </span>
                                </div>

                                <h4 class="font-bold text-slate-800 text-sm">{{ $item->modul_label }}</h4>

                                @if($item->modul === 'kondisi_pertumbuhan' && is_array($payload))
                                    <div class="grid grid-cols-3 gap-3 mt-2.5 bg-white rounded-lg p-2.5 border border-slate-100 text-xs">
                                        <div>
                                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Tinggi</span>
                                            <span class="font-bold text-slate-800">{{ isset($payload['tinggi_cm']) && $payload['tinggi_cm'] !== null ? $payload['tinggi_cm'] . ' cm' : '-' }}</span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Jml Daun</span>
                                            <span class="font-bold text-slate-800">{{ isset($payload['jumlah_daun']) && $payload['jumlah_daun'] !== null ? $payload['jumlah_daun'] . ' helai' : '-' }}</span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Kondisi</span>
                                            <span class="font-bold text-emerald-700 capitalize">{{ str_replace('_', ' ', $payload['kondisi'] ?? '-') }}</span>
                                        </div>
                                    </div>
                                @elseif($item->modul === 'hasil_okulasi' && is_array($payload))
                                    <p class="text-xs text-slate-600 mt-1">
                                        Okulasi: <strong>{{ $payload['batang_bawah'] ?? '-' }}</strong> + <strong>{{ $payload['batang_atas'] ?? '-' }}</strong>
                                        (Status: <span class="font-bold capitalize">{{ $payload['status_okulasi'] ?? '-' }}</span>)
                                    </p>
                                @elseif($item->modul === 'jadwal_perawatan' && is_array($payload))
                                    <p class="text-xs text-slate-600 mt-1">
                                        {{ $payload['jenis_perawatan'] ?? '-' }} &mdash; Status: <span class="font-bold capitalize">{{ $payload['status'] ?? '-' }}</span>
                                    </p>
                                @else
                                    <p class="text-xs text-slate-600 mt-1">{{ $item->keterangan }}</p>
                                @endif

                                @if($item->jenis_aktivitas === 'UPDATE' && !empty($changes))
                                    <div class="mt-2.5 pt-2 border-t border-slate-200/70 space-y-1">
                                        <p class="text-[10px] font-bold text-blue-700 uppercase">Perubahan (Before &rarr; After):</p>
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

                <div class="mt-5">{{ $timeline->links() }}</div>
            @endif
        </div>

        {{-- KOLOM KANAN: DETAIL BIBIT + GRAFIK PERTUMBUHAN PER BIBIT (5 cols) --}}
        <div class="lg:col-span-5 space-y-5">
            {{-- Card Detail Bibit --}}
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-slate-800">Detail Bibit</h3>
                    @if($latestMonitoring)
                        <a href="{{ route('portal.pembibitan.monitoring.edit', $latestMonitoring) }}" class="text-xs px-3 py-1.5 bg-green-50 text-green-700 rounded-lg font-bold hover:bg-green-100 transition">Update Kondisi</a>
                    @else
                        <a href="{{ route('portal.pembibitan.monitoring.create', ['bibit_id' => $selectedBibit->id]) }}" class="text-xs px-3 py-1.5 bg-green-50 text-green-700 rounded-lg font-bold hover:bg-green-100 transition">+ Catat Kondisi</a>
                    @endif
                </div>
                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Kode Bibit</span>
                        <span class="font-mono font-bold text-slate-800">{{ $selectedBibit->kode_bibit }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Varietas</span>
                        <span class="font-bold text-slate-800">{{ $selectedBibit->nama_varietas }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Tanggal Tanam / Semai</span>
                        <span class="font-semibold text-slate-700">{{ $selectedBibit->tanggal_semai?->format('d M Y') ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Status</span>
                        <span class="px-2.5 py-0.5 bg-green-100 text-green-700 rounded-full text-xs font-bold capitalize">{{ str_replace('_', ' ', $selectedBibit->status) }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Kondisi Terakhir</span>
                        <span class="font-bold text-emerald-700 capitalize">{{ str_replace('_', ' ', $selectedBibit->kondisi) }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Tinggi Terakhir</span>
                        <span class="font-bold text-slate-800">{{ $latestMonitoring && $latestMonitoring->tinggi_cm !== null ? $latestMonitoring->tinggi_cm . ' cm' : '-' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500">Jumlah Daun Terakhir</span>
                        <span class="font-bold text-slate-800">{{ $latestMonitoring && $latestMonitoring->jumlah_daun !== null ? $latestMonitoring->jumlah_daun . ' helai' : '-' }}</span>
                    </div>
                    @if($latestOkulasi)
                    <div class="flex justify-between py-1.5">
                        <span class="text-slate-500">Status Okulasi</span>
                        <span class="font-bold text-teal-700 capitalize">{{ $latestOkulasi->status_okulasi }} ({{ $latestOkulasi->batang_atas }})</span>
                    </div>
                    @endif
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100">
                    <a href="{{ route('portal.pembibitan.bibit.edit', $selectedBibit) }}" class="w-full inline-flex items-center justify-center py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                        Edit Bibit
                    </a>
                </div>
            </div>

            {{-- Card Grafik Pertumbuhan Per Bibit (Dari Audit Trail) --}}
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h3 class="font-bold text-slate-800">Grafik Pertumbuhan Bibit</h3>
                        <p class="text-[11px] text-slate-500">Tinggi (cm) & Jumlah Daun (helai) tervalidasi dari Audit Trail</p>
                    </div>
                </div>

                @if(empty($chartData['labels']))
                    <div class="py-10 text-center text-slate-400 text-xs">
                        Belum ada data pengukuran pertumbuhan untuk digambarkan pada grafik.
                    </div>
                @else
                    <div class="relative h-64">
                        <canvas id="growthChart"></canvas>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-3 leading-relaxed">
                        Catatan: Grafik otomatis menampilkan nilai terbaru tiap catatan pertumbuhan (entri yang dikoreksi memakai nilai revisi, dan entri yang dihapus otomatis dikeluarkan).
                    </p>
                @endif
            </div>
        </div>
    </div>
@endif

@if($selectedBibit && !empty($chartData['labels']))
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function() {
    const ctx = document.getElementById('growthChart');
    if (!ctx) return;

    const labels = @json($chartData['labels']);
    const tinggi = @json($chartData['tinggi']);
    const daun = @json($chartData['daun']);

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Tinggi (cm)',
                    data: tinggi,
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22, 163, 74, 0.12)',
                    borderWidth: 2.5,
                    tension: 0.3,
                    fill: true,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    yAxisID: 'y',
                },
                {
                    label: 'Jumlah Daun (helai)',
                    data: daun,
                    borderColor: '#0d9488',
                    backgroundColor: 'rgba(13, 148, 136, 0.08)',
                    borderWidth: 2,
                    borderDash: [5, 4],
                    tension: 0.3,
                    fill: false,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    beginAtZero: true,
                    title: { display: true, text: 'Tinggi (cm)', font: { size: 10 } }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    beginAtZero: true,
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: 'Daun (helai)', font: { size: 10 } }
                }
            }
        }
    });
})();
</script>
@endpush
@endif
</x-portal-layout>
