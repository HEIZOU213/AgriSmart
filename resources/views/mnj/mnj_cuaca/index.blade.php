<x-portal-layout portalName="Manajemen Kebun" pageTitle="Informasi Cuaca" :menuItems="$menuItems">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Informasi Cuaca Kebun</h2>
            <p class="text-xs text-slate-500 mt-1">Ambil prakiraan otomatis dari API Cuaca (Open-Meteo), pantau cuaca per lahan, dan catat kondisi lapangan</p>
        </div>
        <a href="{{ route('portal.manajemen.cuaca.create') }}"
           class="inline-flex items-center justify-center px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white text-sm font-bold rounded-xl shadow-sm transition-all flex-shrink-0 self-start sm:self-auto">
            + Catat Cuaca Manual
        </a>
    </div>

    @if(session('success'))
        <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-800 text-sm font-medium flex items-center justify-between shadow-sm">
            <span>{{ session('success') }}</span>
            <button data-dismiss-parent class="text-emerald-500 hover:text-emerald-700 text-xs font-bold px-2 py-1">✕</button>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-5 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-800 text-sm font-medium flex items-center justify-between shadow-sm">
            <span>{{ session('error') }}</span>
            <button data-dismiss-parent class="text-red-500 hover:text-red-700 text-xs font-bold px-2 py-1">✕</button>
        </div>
    @endif

    {{-- Panel Cuaca Terkini + Rekomendasi + Sinkronisasi API Cuaca --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
            @php
                $displayCuaca = !empty($liveWeather['current']) ? (object) $liveWeather['current'] : $cuacaTerkini;
                $isLiveApi = !empty($liveWeather['current']);
            @endphp
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Cuaca Terkini</span>
                    @if($isLiveApi)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Live API Open-Meteo
                        </span>
                    @elseif($cuacaTerkini)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700">
                            {{ $cuacaTerkini->sumber === 'open-meteo' ? 'API Cuaca (Tersimpan)' : 'Manual' }}
                        </span>
                    @endif
                </div>
                @if($displayCuaca)
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <div class="text-4xl font-black text-slate-900">{{ number_format((float) $displayCuaca->suhu, 1, ',', '.') }}&deg;C</div>
                            <div class="text-sm font-bold text-sky-700 mt-1">{{ $displayCuaca->kondisi_cuaca }}</div>
                            <div class="text-xs text-slate-500 mt-2">
                                @if($isLiveApi)
                                    Lat {{ $activeLat ?? '1.4796' }}, Lon {{ $activeLon ?? '102.1167' }} &bull; {{ $liveWeather['fetched_at'] ?? '-' }}
                                @else
                                    {{ $cuacaTerkini->lahan->nama_lahan ?? 'Umum (Semua Lahan)' }} &bull; {{ $cuacaTerkini->tanggal ? $cuacaTerkini->tanggal->format('d M Y') : '-' }}
                                @endif
                            </div>
                        </div>
                        <div class="text-right text-xs text-slate-500 space-y-1">
                            @if(!is_null($displayCuaca->kelembaban))
                                <div>Kelembaban: <span class="font-bold text-slate-700">{{ $displayCuaca->kelembaban }}%</span></div>
                            @endif
                            @if(!is_null($displayCuaca->kecepatan_angin))
                                <div>Angin: <span class="font-bold text-slate-700">{{ $displayCuaca->kecepatan_angin }} km/jam</span></div>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="py-4 text-xs text-slate-400">Belum ada catatan cuaca. Sinkronkan dari API atau catat secara manual.</div>
                @endif
            </div>

            @if(!empty($rekomendasiCuaca))
                <div class="mt-4 p-3 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                    <p class="font-bold text-slate-800">{{ $rekomendasiCuaca['judul'] }}</p>
                    <p class="text-slate-600 mt-1">{{ $rekomendasiCuaca['saran'] }}</p>
                </div>
            @endif
        </div>

        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="font-extrabold text-slate-800 text-sm">Ambil &amp; Simpan Prakiraan dari API Cuaca (Open-Meteo)</h3>
                    <p class="text-xs text-slate-500">Data live ditarik otomatis saat halaman dibuka. Pilih lahan &amp; lokasi bila ingin menyimpan ke riwayat kebun.</p>
                </div>
                <a href="{{ route('portal.manajemen.cuaca.index', ['latitude' => $activeLat ?? 1.4796, 'longitude' => $activeLon ?? 102.1167, 'refresh' => 1]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition self-start sm:self-auto">
                    Refresh Live API
                </a>
            </div>

            @if(!empty($lokasiPresets))
                <div class="mb-4">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Preset Wilayah Kebun</label>
                    <select id="cuaca_preset_lokasi" class="w-full sm:w-80 px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                        <option value="">-- Pilih Preset Lokasi Wilayah --</option>
                        @foreach($lokasiPresets as $preset)
                            <option value="{{ $preset['lat'] }},{{ $preset['lon'] }}">{{ $preset['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <form action="{{ route('portal.manajemen.cuaca.sync') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Lahan</label>
                    <select name="lahan_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                        <option value="">-- Umum / Semua Lahan --</option>
                        @foreach($lahanList as $l)
                            <option value="{{ $l->id }}">{{ $l->nama_lahan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Latitude</label>
                    <input type="text" id="cuaca_lat" name="latitude" value="{{ old('latitude', $activeLat ?? '1.4796') }}" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Longitude</label>
                    <input type="text" id="cuaca_lon" name="longitude" value="{{ old('longitude', $activeLon ?? '102.1167') }}" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                </div>
                <div class="sm:col-span-4 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                        Sinkronkan Data Cuaca Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Prakiraan 5 Hari ke Depan (Jika baru disinkronkan dari API Cuaca) --}}
    @if(!empty($prakiraanHarian))
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-extrabold text-slate-800 text-sm">Prakiraan Cuaca 5 Hari ke Depan</h3>
                    <p class="text-xs text-slate-400">Hasil olahan data harian dari API Cuaca Open-Meteo</p>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach($prakiraanHarian as $fc)
                    <div class="p-4 rounded-2xl bg-sky-50/50 border border-sky-100 text-center">
                        <div class="text-xs font-bold text-slate-500">{{ \Carbon\Carbon::parse($fc['tanggal'])->format('d M Y') }}</div>
                        <div class="text-sm font-extrabold text-sky-800 mt-1">{{ $fc['kondisi'] }}</div>
                        <div class="text-xs font-bold text-slate-700 mt-2">
                            {{ $fc['suhu_min'] !== null ? number_format((float) $fc['suhu_min'], 1, ',', '.') : '-' }}&deg; - {{ $fc['suhu_max'] !== null ? number_format((float) $fc['suhu_max'], 1, ',', '.') : '-' }}&deg;C
                        </div>
                        @if($fc['peluang_hujan'] !== null)
                            <div class="text-[11px] text-slate-500 mt-1">Peluang hujan: {{ $fc['peluang_hujan'] }}%</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Status Cuaca Terbaru per Lahan --}}
    @if(isset($cuacaPerLahan) && $cuacaPerLahan->isNotEmpty())
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 mb-6">
            <h3 class="font-extrabold text-slate-800 text-sm mb-3">Ringkasan Cuaca Terbaru per Lahan</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($cuacaPerLahan as $row)
                    <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-100 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 text-xs truncate">{{ $row->lahan->nama_lahan }}</div>
                            <div class="text-[11px] text-slate-400 truncate">{{ $row->lahan->lokasi ?: 'Lokasi belum diisi' }}</div>
                            @if($row->cuaca)
                                <div class="text-[11px] text-sky-700 font-semibold mt-1">
                                    {{ $row->cuaca->kondisi_cuaca }} &bull; {{ optional($row->cuaca->tanggal)->format('d M Y') }}
                                </div>
                            @else
                                <div class="text-[11px] text-slate-400 italic mt-1">Belum ada data cuaca</div>
                            @endif
                        </div>
                        <div class="text-right flex-shrink-0">
                            @if($row->cuaca)
                                <span class="text-lg font-black text-slate-900">{{ number_format($row->cuaca->suhu, 1, ',', '.') }}&deg;C</span>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Filter Riwayat Cuaca --}}
    <form method="GET" action="{{ route('portal.manajemen.cuaca.index') }}" class="mb-4 bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Lahan</label>
                <select name="lahan_id" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                    <option value="">Semua Lahan</option>
                    @foreach($lahanList as $l)
                        <option value="{{ $l->id }}" {{ request('lahan_id') == $l->id ? 'selected' : '' }}>{{ $l->nama_lahan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Dari Tanggal</label>
                <input type="date" name="dari_tanggal" value="{{ request('dari_tanggal') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Sampai Tanggal</label>
                <input type="date" name="sampai_tanggal" value="{{ request('sampai_tanggal') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition">Filter</button>
                <a href="{{ route('portal.manajemen.cuaca.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition">Reset</a>
            </div>
        </div>
    </form>

    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left min-w-[760px]">
                <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-600 uppercase text-[11px] tracking-wider font-bold">
                    <tr>
                        <th class="px-5 py-4 whitespace-nowrap">Tanggal</th>
                        <th class="px-5 py-4 whitespace-nowrap">Lahan</th>
                        <th class="px-5 py-4 whitespace-nowrap">Suhu</th>
                        <th class="px-5 py-4 whitespace-nowrap">Kondisi Cuaca</th>
                        <th class="px-5 py-4 whitespace-nowrap">Detail</th>
                        <th class="px-5 py-4 whitespace-nowrap">Sumber</th>
                        <th class="px-5 py-4 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($cuaca as $c)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-5 py-4 text-xs font-semibold text-slate-600">
                            {{ $c->tanggal ? $c->tanggal->format('d M Y') : '-' }}
                        </td>
                        <td class="px-5 py-4 text-xs font-bold text-slate-800">
                            {{ $c->lahan->nama_lahan ?? 'Umum (Semua Lahan)' }}
                        </td>
                        <td class="px-5 py-4 font-black text-slate-900">
                            {{ number_format($c->suhu, 1, ',', '.') }}&deg;C
                        </td>
                        <td class="px-5 py-4">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700">
                                {{ $c->kondisi_cuaca }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-500">
                            @if(!is_null($c->kelembaban)) Kelembaban {{ $c->kelembaban }}% @endif
                            @if(!is_null($c->kecepatan_angin)) &bull; Angin {{ $c->kecepatan_angin }} km/j @endif
                            @if(is_null($c->kelembaban) && is_null($c->kecepatan_angin)) - @endif
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-500">
                            {{ $c->sumber === 'open-meteo' ? 'API Cuaca' : 'Manual' }}
                        </td>
                        <td class="px-5 py-4 text-center">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('portal.manajemen.cuaca.edit', $c) }}"
                                   title="Edit Cuaca"
                                   class="p-1.5 bg-slate-50 hover:bg-blue-600 text-slate-600 hover:text-white rounded-xl text-xs font-bold transition-all shadow-sm inline-flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </a>
                                <form action="{{ route('portal.manajemen.cuaca.destroy', $c) }}" method="POST" class="inline" data-confirm="Hapus data informasi cuaca ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Hapus Cuaca"
                                            class="p-1.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white rounded-xl text-xs font-bold transition-all shadow-sm inline-flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                            Belum ada data informasi cuaca yang tersimpan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">
        {{ $cuaca->links() }}
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        document.addEventListener('DOMContentLoaded', function () {
            var preset = document.getElementById('cuaca_preset_lokasi');
            if (preset) {
                preset.addEventListener('change', function () {
                    if (!this.value) return;
                    var parts = this.value.split(',');
                    if (parts.length === 2) {
                        document.getElementById('cuaca_lat').value = parts[0];
                        document.getElementById('cuaca_lon').value = parts[1];
                    }
                });
            }
        });
    </script>
</x-portal-layout>
