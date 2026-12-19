@php $menuItems = $menuItems ?? []; @endphp
<x-portal-layout portalName="Manajemen Kebun" pageTitle="Dashboard Manajemen Kebun" :menuItems="$menuItems">

{{-- Alert Notifikasi --}}
@if(session('success'))
    <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-2xl text-green-800 text-sm font-medium flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-3">
            <span class="w-2.5 h-2.5 rounded-full bg-green-600 flex-shrink-0"></span>
            <span>{{ session('success') }}</span>
        </div>
        <button data-dismiss-parent class="text-green-600 hover:text-green-800 text-xs font-bold px-2 py-1">✕</button>
    </div>
@endif

{{-- Header Banner --}}
<div class="bg-green-700 rounded-2xl p-6 sm:p-8 text-white shadow-sm border border-green-800 mb-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Selamat Datang, {{ Auth::user()->name }}!</h1>
            <p class="text-green-100 text-sm mt-1.5 max-w-xl">
                Pantau data lahan, persediaan kebun, jadwal tanam &amp; panen, hasil panen, biaya operasional, serta informasi cuaca perkebunan durian Anda secara terintegrasi.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('portal.manajemen.cuaca.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 bg-green-800 hover:bg-green-900 text-white text-xs sm:text-sm font-bold rounded-xl transition-colors border border-green-500 shadow-sm">
                Info Cuaca
            </a>
            <a href="{{ route('portal.manajemen.jadwal.create') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 bg-green-800 hover:bg-green-900 text-white text-xs sm:text-sm font-bold rounded-xl transition-colors border border-green-500 shadow-sm">
                + Buat Jadwal
            </a>
            <a href="{{ route('portal.manajemen.biaya.create') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 bg-green-800 hover:bg-green-900 text-white text-xs sm:text-sm font-bold rounded-xl transition-colors border border-green-500 shadow-sm">
                + Catat Biaya
            </a>
            <a href="{{ route('portal.manajemen.panen.create') }}"
               class="inline-flex items-center justify-center px-5 py-2.5 bg-white text-green-800 hover:bg-green-50 text-xs sm:text-sm font-extrabold rounded-xl transition-colors shadow-sm">
                + Catat Panen
            </a>
        </div>
    </div>
</div>

{{-- 4 Kartu Statistik Utama (Sesuai Proposal Gambar 3.19) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    {{-- 1. Total Lahan --}}
    <a href="{{ route('portal.manajemen.lahan.index') }}"
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-green-400 transition-colors group flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <span class="text-xs font-bold text-slate-500 block">Total Lahan</span>
            <div class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">{{ $stats['total_lahan'] }}</div>
            <div class="text-[11px] font-medium text-slate-400 mt-0.5 truncate">
                Lokasi lahan terdaftar &bull; {{ number_format($stats['total_luas_ha'], 2, ',', '.') }} Ha
            </div>
        </div>
    </a>

    {{-- 2. Persediaan Kebun --}}
    <a href="{{ route('portal.manajemen.stok.index') }}"
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-blue-400 transition-colors group flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-700 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <span class="text-xs font-bold text-slate-500 block">Persediaan Kebun</span>
            <div class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">{{ number_format($stats['total_stok_item'], 0, ',', '.') }}</div>
            <div class="text-[11px] font-medium text-slate-400 mt-0.5 truncate">
                Jenis barang tersedia &bull; {{ $stats['total_pohon'] }} pohon
            </div>
        </div>
    </a>

    {{-- 3. Total Panen --}}
    <a href="{{ route('portal.manajemen.panen.index') }}"
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-amber-400 transition-colors group flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <span class="text-xs font-bold text-slate-500 block">Total Panen</span>
            <div class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">{{ number_format($stats['total_panen_kg'], 1, ',', '.') }} <span class="text-sm font-bold text-slate-500">Kg</span></div>
            <div class="text-[11px] font-medium text-slate-400 mt-0.5 truncate">
                Total hasil panen &bull; Bln ini Rp {{ number_format($stats['pendapatan_panen'], 0, ',', '.') }}
            </div>
        </div>
    </a>

    {{-- 4. Biaya Operasional --}}
    <a href="{{ route('portal.manajemen.biaya.index') }}"
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-purple-400 transition-colors group flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-700 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <span class="text-xs font-bold text-slate-500 block">Biaya Operasional</span>
            <div class="text-xl font-extrabold text-slate-900 tracking-tight mt-0.5 truncate">Rp {{ number_format($stats['total_biaya'] ?? $stats['biaya_bulan_ini'], 0, ',', '.') }}</div>
            <div class="text-[11px] font-medium text-slate-400 mt-0.5 truncate">
                Total biaya &bull; Bln ini Rp {{ number_format($stats['biaya_bulan_ini'], 0, ',', '.') }}
            </div>
        </div>
    </a>
</div>

{{-- Baris Tengah: Grafik Hasil Panen (6 Bulan), Grafik Biaya Operasional (6 Bulan), & Informasi Cuaca --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    {{-- Grafik Hasil Panen (6 Bulan Terakhir) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-bold text-slate-800 text-sm">Hasil Panen (6 Bulan Terakhir)</h3>
            <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Kg</span>
        </div>
        @php
            $panenSeries = $chartPanen6Bulan ?? [];
            $maxPanen = max((float) ($maxPanenChart ?? 1), 1);
            $midPanen = $maxPanen / 2;
        @endphp
        <div class="relative h-44 flex items-end gap-3 pt-4 pb-1 px-2 border-b border-slate-200">
            @foreach($panenSeries as $item)
                @php
                    $pct = $item['total'] > 0 ? max(8, round(($item['total'] / $maxPanen) * 100)) : 2;
                @endphp
                <div class="flex-1 flex flex-col items-center justify-end h-full group">
                    <span class="text-[10px] font-bold text-slate-600 mb-1 opacity-85">
                        {{ $item['total'] > 0 ? number_format($item['total'], 0, ',', '.') : '0' }}
                    </span>
                    <div class="w-full max-w-[28px] rounded-t-md {{ $item['total'] > 0 ? 'bg-green-700 group-hover:bg-green-800' : 'bg-slate-200' }} transition-all"
                         style="height: {{ $pct }}%;"
                         title="{{ $item['label'] }}: {{ number_format($item['total'], 1, ',', '.') }} Kg"></div>
                </div>
            @endforeach
        </div>
        <div class="flex items-center justify-between px-2 pt-2 text-[11px] font-semibold text-slate-500">
            @foreach($panenSeries as $item)
                <span class="flex-1 text-center">{{ $item['label'] }}</span>
            @endforeach
        </div>
        <div class="mt-3 flex items-center justify-center gap-1.5 text-[11px] font-semibold text-slate-500">
            <span class="w-2.5 h-2.5 rounded-sm bg-green-700 inline-block"></span>
            <span>Total Panen Bulanan (Kg)</span>
        </div>
    </div>

    {{-- Grafik Biaya Operasional (6 Bulan Terakhir) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-bold text-slate-800 text-sm">Biaya Operasional (6 Bulan Terakhir)</h3>
            <span class="text-[11px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full">Rp</span>
        </div>
        @php
            $biayaSeries = $chartBiaya6Bulan ?? [];
            $maxBiaya = max((float) ($maxBiayaChart ?? 1), 1);
            $svgPoints = [];
            $dotCoords = [];
            $countB = count($biayaSeries);
            foreach ($biayaSeries as $idx => $bItem) {
                $x = $countB > 1 ? 20 + ($idx * (260 / ($countB - 1))) : 150;
                $y = 115 - (($bItem['total'] / $maxBiaya) * 95);
                $svgPoints[] = round($x, 1) . ',' . round($y, 1);
                $dotCoords[] = ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $bItem['label'], 'total' => $bItem['total']];
            }
        @endphp
        <div class="h-44 flex flex-col justify-end">
            <svg viewBox="0 0 300 130" class="w-full h-36 overflow-visible">
                <line x1="15" y1="20" x2="285" y2="20" stroke="#e2e8f0" stroke-width="1" />
                <line x1="15" y1="67" x2="285" y2="67" stroke="#e2e8f0" stroke-width="1" />
                <line x1="15" y1="115" x2="285" y2="115" stroke="#cbd5e1" stroke-width="1" />
                @if(count($svgPoints) >= 2)
                    <polyline fill="none" stroke="#15803d" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ implode(' ', $svgPoints) }}" />
                @endif
                @foreach($dotCoords as $pt)
                    <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="4.5" fill="#15803d" stroke="#ffffff" stroke-width="1.5">
                        <title>{{ $pt['label'] }}: Rp {{ number_format($pt['total'], 0, ',', '.') }}</title>
                    </circle>
                @endforeach
            </svg>
            <div class="flex items-center justify-between px-2 pt-1 text-[11px] font-semibold text-slate-500">
                @foreach($biayaSeries as $bItem)
                    <span class="flex-1 text-center">{{ $bItem['label'] }}</span>
                @endforeach
            </div>
        </div>
        <div class="mt-3 flex items-center justify-center gap-1.5 text-[11px] font-semibold text-slate-500">
            <span class="w-2.5 h-2.5 rounded-full bg-green-700 inline-block"></span>
            <span>Pengeluaran Bulanan (Rp)</span>
        </div>
    </div>

    {{-- Kartu Informasi Cuaca --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-slate-800 text-sm">Informasi Cuaca</h3>
                <a href="{{ route('portal.manajemen.cuaca.index') }}" class="text-xs font-bold text-green-700 hover:underline">Kelola &rarr;</a>
            </div>

            @if(!empty($cuacaTerkini))
                @php
                    $kCuaca = strtolower((string) $cuacaTerkini->kondisi_cuaca);
                    $isRain = str_contains($kCuaca, 'hujan') || str_contains($kCuaca, 'gerimis') || str_contains($kCuaca, 'badai');
                @endphp
                <div class="flex items-center gap-4 py-2">
                    <div class="w-16 h-16 rounded-2xl {{ $isRain ? 'bg-sky-50 text-sky-600' : 'bg-amber-50 text-amber-500' }} flex items-center justify-center flex-shrink-0">
                        @if($isRain)
                            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15zm5 4l-1 3m5-3l-1 3m5-3l-1 3"/></svg>
                        @else
                            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        @endif
                    </div>
                    <div>
                        <div class="text-3xl font-black text-slate-900">{{ number_format($cuacaTerkini->suhu, 1, ',', '.') }}&deg;C</div>
                        <div class="text-sm font-bold text-slate-700">{{ $cuacaTerkini->kondisi_cuaca }}</div>
                    </div>
                </div>
                <div class="mt-3 space-y-1 text-xs text-slate-600">
                    @if(!is_null($cuacaTerkini->kelembaban))
                        <div>Kelembaban: <span class="font-bold text-slate-800">{{ $cuacaTerkini->kelembaban }}%</span></div>
                    @endif
                    @if(!is_null($cuacaTerkini->kecepatan_angin))
                        <div>Angin: <span class="font-bold text-slate-800">{{ $cuacaTerkini->kecepatan_angin }} km/jam</span></div>
                    @endif
                    <div class="text-slate-400">
                        Lahan: <span class="font-semibold text-slate-600">{{ $cuacaTerkini->lahan->nama_lahan ?? 'Semua Lahan' }}</span> &bull;
                        Diperbarui: {{ optional($cuacaTerkini->tanggal)->format('d/m/Y') }}
                    </div>
                </div>
            @else
                <div class="py-4 text-center">
                    <p class="text-xs text-slate-500 mb-3">Belum ada data informasi cuaca kebun.</p>
                    <form action="{{ route('portal.manajemen.cuaca.sync') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-xl transition shadow-sm">
                            Ambil Cuaca dari API Sekarang
                        </button>
                    </form>
                </div>
            @endif
        </div>

        @if(!empty($rekomendasiCuaca))
            <div class="mt-3 p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-[11px] text-slate-600">
                <span class="font-bold text-slate-800 block">{{ $rekomendasiCuaca['judul'] }}</span>
                <span>{{ $rekomendasiCuaca['saran'] }}</span>
            </div>
        @endif
    </div>
</div>

{{-- Aktivitas Terbaru & Ringkasan (Sesuai Proposal Gambar 3.19) --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    {{-- Tabel Aktivitas Terbaru --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Aktivitas Terbaru</h3>
                    <p class="text-xs text-slate-400">Riwayat perubahan dan akses data pada modul manajemen kebun (Hash Chain SHA-256)</p>
                </div>
                @if(!empty($hashChainStatus))
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ ($hashChainStatus['is_valid'] ?? false) ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                        {{ ($hashChainStatus['is_valid'] ?? false) ? 'Hash Chain Valid' : 'Hash Chain Broken' }}
                    </span>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="px-3 py-2.5 whitespace-nowrap">Waktu</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Aktivitas</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Keterangan</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Hash (SHA-256)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($aktivitasTerbaru ?? [] as $act)
                            @php
                                $actStatus = $hashChainStatus['row_statuses'][$act->id]['status'] ?? null;
                            @endphp
                            <tr>
                                <td class="px-3 py-2.5 text-slate-500 whitespace-nowrap">{{ optional($act->waktu)->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-2.5 font-bold text-slate-800 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] mr-1.5 {{ $act->aktivitas === 'DELETE' ? 'bg-red-100 text-red-700' : ($act->aktivitas === 'UPDATE' ? 'bg-blue-100 text-blue-700' : ($act->aktivitas === 'AKSES' ? 'bg-slate-100 text-slate-700' : 'bg-emerald-100 text-emerald-700')) }}">
                                        {{ $act->aktivitas }}
                                    </span>
                                    {{ $act->modul_label }}
                                </td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $act->keterangan }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px]">
                                    <span class="text-slate-600" title="{{ $act->current_hash }}">{{ $act->short_current_hash }}</span>
                                    @if($actStatus === 'broken')
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-red-100 text-red-700 text-[10px] font-sans font-bold">Broken</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-6 text-center text-slate-400">Belum ada aktivitas tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
            <a href="{{ route('portal.manajemen.aktivitas') }}" class="text-xs font-bold text-green-700 hover:underline">
                Lihat semua aktivitas &amp; verifikasi Hash Chain &rarr;
            </a>
        </div>
    </div>

    {{-- Kartu Ringkasan --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <h3 class="font-bold text-slate-800 text-base mb-4">Ringkasan</h3>
            <div class="space-y-3">
                <a href="{{ route('portal.manajemen.jadwal.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-green-50 border border-slate-100 transition">
                    <span class="text-xs font-semibold text-slate-700">Jadwal Tanam Akan Datang</span>
                    <span class="text-sm font-extrabold text-slate-900">{{ $stats['jadwal_tanam_mendatang'] ?? 0 }}</span>
                </a>
                <a href="{{ route('portal.manajemen.jadwal.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-green-50 border border-slate-100 transition">
                    <span class="text-xs font-semibold text-slate-700">Jadwal Panen Akan Datang</span>
                    <span class="text-sm font-extrabold text-slate-900">{{ $stats['jadwal_panen_mendatang'] ?? 0 }}</span>
                </a>
                <a href="{{ route('portal.manajemen.stok.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-amber-50 border border-slate-100 transition">
                    <span class="text-xs font-semibold text-slate-700">Persediaan Hampir Habis</span>
                    <span class="text-sm font-extrabold {{ ($stats['persediaan_hampir_habis'] ?? 0) > 0 ? 'text-amber-700' : 'text-slate-900' }}">{{ $stats['persediaan_hampir_habis'] ?? 0 }}</span>
                </a>
                <a href="{{ route('portal.manajemen.biaya.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-rose-50 border border-slate-100 transition">
                    <span class="text-xs font-semibold text-slate-700">Biaya Operasional Bulan Ini</span>
                    <span class="text-sm font-extrabold text-rose-700">Rp {{ number_format($stats['biaya_bulan_ini'], 0, ',', '.') }}</span>
                </a>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 text-right">
            <a href="{{ route('portal.manajemen.laporan') }}" class="text-xs font-bold text-green-700 hover:underline">Lihat Laporan Lengkap &rarr;</a>
        </div>
    </div>
</div>

{{-- Grid Operasional: Jadwal, Hasil Panen, Lahan, & Persediaan Menipis --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    {{-- Jadwal Tanam & Panen Mendatang --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Jadwal Tanam &amp; Panen</h3>
                    <p class="text-xs text-slate-400">Agenda penanaman, panen, dan operasional pending terdekat</p>
                </div>
                <a href="{{ route('portal.manajemen.jadwal.index') }}" class="text-xs font-bold text-green-600 hover:underline">Lihat Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($jadwalMendatang as $j)
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-slate-800 text-sm truncate">
                            {{ $j->varietas_durian ? $j->varietas_durian . ' — ' . $j->jenis_aktivitas : $j->jenis_aktivitas }}
                        </div>
                        <div class="flex items-center gap-2 mt-1 text-xs text-slate-500 font-medium">
                            <span class="text-green-700 font-semibold">{{ $j->lahan->nama_lahan ?? 'Semua Lahan' }}</span>
                            <span>&bull;</span>
                            <span>{{ $j->tanggal_tanam ? 'Tanam: ' . $j->tanggal_tanam->format('d M Y') : ($j->tanggal ? $j->tanggal->format('d M Y') : '-') }}</span>
                            @if($j->tanggal_panen)
                                <span>&bull;</span>
                                <span>Panen: {{ $j->tanggal_panen->format('d M Y') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <form action="{{ route('portal.manajemen.jadwal.selesai', $j) }}" method="POST" class="inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" title="Tandai Selesai"
                                    class="px-2.5 py-1.5 bg-green-50 hover:bg-green-600 text-green-700 hover:text-white rounded-lg text-xs font-bold transition-colors">
                                Selesai
                            </button>
                        </form>
                        <a href="{{ route('portal.manajemen.jadwal.edit', $j) }}"
                           class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition-colors">
                            Edit
                        </a>
                    </div>
                </div>
                @empty
                <div class="text-center py-8">
                    <p class="text-xs text-slate-500 font-semibold">Tidak ada jadwal pending saat ini.</p>
                </div>
                @endforelse
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-slate-100">
            <a href="{{ route('portal.manajemen.jadwal.create') }}"
               class="w-full py-2.5 rounded-xl border border-dashed border-slate-300 hover:border-green-500 text-slate-600 hover:text-green-700 font-bold text-xs flex items-center justify-center transition-colors">
                + Tambah Agenda Jadwal Baru
            </a>
        </div>
    </div>

    {{-- Hasil Panen Terkini --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Hasil Panen Terkini</h3>
                    <p class="text-xs text-slate-400">Pencatatan buah durian per lahan beserta kualitas &amp; satuan</p>
                </div>
                <a href="{{ route('portal.manajemen.panen.index') }}" class="text-xs font-bold text-green-600 hover:underline">Lihat Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($panenTerbaru as $p)
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-slate-800 text-sm flex items-center gap-2 flex-wrap">
                            <span>{{ $p->varietas }}</span>
                            @if($p->kualitas)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">{{ $p->kualitas }}</span>
                            @endif
                            @if($p->pohon)
                                <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-green-100 text-green-800">{{ $p->pohon->kode_pohon }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 mt-1 text-xs text-slate-500 font-medium">
                            <span>{{ $p->lahan->nama_lahan ?? 'Kebun Utama' }}</span>
                            <span>&bull;</span>
                            <span class="font-bold text-slate-700">{{ number_format($p->jumlah_kg, 1, ',', '.') }} {{ $p->satuan ?? 'Kg' }}</span>
                            @if($p->harga_per_kg)
                                <span>&bull;</span>
                                <span class="text-green-700 font-extrabold">Rp {{ number_format($p->jumlah_kg * $p->harga_per_kg, 0, ',', '.') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex-shrink-0">
                        <a href="{{ route('petani.produk.create', ['varietas' => $p->varietas, 'stok' => (int)$p->jumlah_kg, 'harga' => $p->harga_per_kg ?: 100000]) }}"
                           class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white rounded-lg text-xs font-bold transition-colors shadow-sm inline-flex items-center">
                            Jual di Toko
                        </a>
                    </div>
                </div>
                @empty
                <div class="text-center py-8">
                    <p class="text-xs text-slate-500 font-semibold">Belum ada panen yang tercatat baru-baru ini.</p>
                </div>
                @endforelse
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
            <a href="{{ route('portal.manajemen.panen.create') }}" class="text-xs font-bold text-green-600 hover:text-green-700">
                Catat Hasil Panen Baru
            </a>
            <a href="{{ route('portal.manajemen.laporan') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                Buka Laporan &rarr;
            </a>
        </div>
    </div>

    {{-- Kondisi Blok Lahan --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Kondisi Blok Lahan</h3>
                    <p class="text-xs text-slate-400">Status lahan dan keterkaitan data operasional</p>
                </div>
                <a href="{{ route('portal.manajemen.lahan.index') }}" class="text-xs font-bold text-green-600 hover:underline">Kelola Lahan</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($lahanList as $l)
                <div class="py-3.5 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800 text-sm">{{ $l->nama_lahan }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Luas: {{ $l->luas_ha }} Ha &bull; {{ $l->jumlah_pohon ?? 0 }} Pohon Durian
                            @if($l->lokasi) &bull; {{ $l->lokasi }} @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 text-xs font-bold rounded-full {{ $l->kondisi == 'baik' ? 'bg-green-100 text-green-800' : ($l->kondisi == 'buruk' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                            {{ ucfirst($l->kondisi) }}
                        </span>
                        <a href="{{ route('portal.manajemen.lahan.edit', $l) }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition-colors">
                            Edit
                        </a>
                    </div>
                </div>
                @empty
                <p class="text-xs text-slate-400 text-center py-6">Belum ada data lahan yang terdaftar.</p>
                @endforelse
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-slate-100">
            <a href="{{ route('portal.manajemen.lahan.create') }}" class="text-xs font-bold text-green-600 hover:text-green-700 flex items-center justify-center">
                Tambah Blok Lahan Baru
            </a>
        </div>
    </div>

    {{-- Peringatan Persediaan Kebun (Sisa <= 5) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Peringatan Persediaan Kebun</h3>
                    <p class="text-xs text-slate-400">Saprotan &amp; perlengkapan yang menipis (Sisa &le; 5)</p>
                </div>
                <a href="{{ route('portal.manajemen.stok.index') }}" class="text-xs font-bold text-green-600 hover:underline">Persediaan Kebun</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($stokMenipis as $s)
                <div class="py-3.5 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800 text-sm">{{ $s->nama_barang }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Kategori: {{ $s->kategori }} &bull; {{ $s->lahan->nama_lahan ?? 'Semua Lahan' }}
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-full text-xs font-extrabold {{ $s->jumlah <= 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                            {{ $s->jumlah <= 0 ? 'HABIS' : 'Sisa ' . $s->jumlah . ' ' . $s->satuan }}
                        </span>
                        <a href="{{ route('portal.manajemen.stok.edit', $s) }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition-colors">
                            Edit
                        </a>
                    </div>
                </div>
                @empty
                <div class="text-center py-6">
                    <p class="text-xs font-bold text-slate-700">Persediaan Kebun Aman</p>
                    <p class="text-xs text-slate-400 mt-0.5">Semua persediaan dalam kondisi cukup.</p>
                </div>
                @endforelse
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-slate-100">
            <a href="{{ route('portal.manajemen.stok.create') }}" class="text-xs font-bold text-green-600 hover:text-green-700 flex items-center justify-center">
                Tambah Persediaan Kebun Baru
            </a>
        </div>
    </div>
</div>

{{-- Akses Cepat (Quick Access Grid) --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h3 class="font-extrabold text-slate-800 text-lg">Pintasan &amp; Akses Cepat</h3>
            <p class="text-xs text-slate-400 mt-0.5">Menu pintasan untuk alur kerja operasional manajemen kebun</p>
        </div>
        <span class="text-xs px-3 py-1 bg-slate-100 text-slate-600 font-bold rounded-full">6 Menu Utama</span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <a href="{{ route('portal.manajemen.panen.create') }}"
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Catat Panen</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Input hasil panen buah durian</span>
            </div>
        </a>

        <a href="{{ route('portal.manajemen.jadwal.create') }}"
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Buat Jadwal</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Jadwal tanam &amp; panen kebun</span>
            </div>
        </a>

        <a href="{{ route('portal.manajemen.biaya.create') }}"
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Catat Biaya</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Pengeluaran operasional kebun</span>
            </div>
        </a>

        <a href="{{ route('portal.manajemen.lahan.index') }}"
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Data Lahan</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Blok lahan &amp; persediaan kebun</span>
            </div>
        </a>

        <a href="{{ route('portal.manajemen.cuaca.index') }}"
           class="p-5 rounded-2xl bg-slate-50 hover:bg-sky-50 border border-slate-200 hover:border-sky-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-sky-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-sky-700">Info Cuaca</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Prakiraan &amp; catatan cuaca lahan</span>
            </div>
        </a>

        <a href="{{ route('portal.manajemen.laporan') }}"
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Laporan</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Rekap panen &amp; keuangan kebun</span>
            </div>
        </a>
    </div>
</div>
</x-portal-layout>
