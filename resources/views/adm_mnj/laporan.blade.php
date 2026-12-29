@php
    $layoutComponent = $layoutComponent ?? 'admin-layout';
    $laporanRoute = $laporanRoute ?? 'admin.laporan-mnj';
    $laporanExportRoute = $laporanExportRoute ?? 'admin.laporan-mnj.export';
@endphp
<x-dynamic-component :component="$layoutComponent">
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-green-50 text-green-700 text-[11px] font-bold uppercase tracking-wider border border-green-100 mb-1.5">
                    Manajemen Perkebunan Durian (MNJ)
                </div>
                <h2 class="text-2xl font-extrabold text-slate-900">Laporan &amp; Analisis Manajemen Kebun</h2>
                <p class="text-xs text-slate-500 mt-1">Pilih pemilik kebun, periode, dan lahan untuk melihat laporan panen, biaya operasional, persediaan, jadwal, serta unduh atau cetak laporan.</p>
            </div>
            <div class="print:hidden flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <a href="{{ route($laporanExportRoute, request()->query()) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Unduh Laporan (CSV)
                </a>
                <button type="button" id="btn_cetak_laporan"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak Laporan
                </button>
            </div>
        </div>
    </x-slot>

    {{-- Header Cetak Resmi (Hanya muncul saat print) --}}
    <div class="hidden print:block mb-6 pb-4 border-b-2 border-slate-800">
        <h1 class="text-xl font-extrabold text-slate-900">LAPORAN MANAJEMEN PERKEBUNAN DURIAN</h1>
        <p class="text-xs text-slate-600 mt-1">
            Admin: {{ Auth::user()->name }} &bull;
            Periode: {{ ($filters['dari_tanggal'] ?: 'Awal') }} s/d {{ ($filters['sampai_tanggal'] ?: 'Sekarang') }} &bull;
            Dicetak: {{ now()->format('d/m/Y H:i') }}
        </p>
    </div>

    {{-- Filter Pemilik Kebun, Periode & Lahan --}}
    <form method="GET" action="{{ route($laporanRoute) }}" class="print:hidden bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Pemilik Kebun</label>
                <select name="pekebun_id" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                    <option value="">Semua Pemilik Kebun</option>
                    @foreach($pekebunList ?? [] as $pk)
                        <option value="{{ $pk->id }}" {{ ($filters['pekebun_id'] ?? '') == $pk->id ? 'selected' : '' }}>{{ $pk->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Pilihan Periode</label>
                <select name="periode" id="laporan_periode" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                    <option value="" {{ empty($filters['periode']) ? 'selected' : '' }}>Semua Periode</option>
                    <option value="bulan_ini" {{ ($filters['periode'] ?? '') === 'bulan_ini' ? 'selected' : '' }}>Bulan Ini</option>
                    <option value="3_bulan" {{ ($filters['periode'] ?? '') === '3_bulan' ? 'selected' : '' }}>3 Bulan Terakhir</option>
                    <option value="6_bulan" {{ ($filters['periode'] ?? '') === '6_bulan' ? 'selected' : '' }}>6 Bulan Terakhir</option>
                    <option value="tahun_ini" {{ ($filters['periode'] ?? '') === 'tahun_ini' ? 'selected' : '' }}>Tahun Ini</option>
                    <option value="kustom" {{ ($filters['periode'] ?? '') === 'kustom' ? 'selected' : '' }}>Rentang Tanggal Kustom</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Dari Tanggal</label>
                <input type="date" name="dari_tanggal" id="laporan_dari" value="{{ $filters['dari_tanggal'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Sampai Tanggal</label>
                <input type="date" name="sampai_tanggal" id="laporan_sampai" value="{{ $filters['sampai_tanggal'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Lahan</label>
                <select name="lahan_id" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                    <option value="">Semua Lahan</option>
                    @foreach($lahanList ?? [] as $l)
                        <option value="{{ $l->id }}" {{ ($filters['lahan_id'] ?? '') == $l->id ? 'selected' : '' }}>{{ $l->nama_lahan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl transition">Tampilkan</button>
                <a href="{{ route($laporanRoute) }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition">Reset</a>
            </div>
        </div>
    </form>

    {{-- Ringkasan Finansial & Produksi (4 Kartu) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Hasil Panen</span>
                <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="text-2xl font-black text-slate-900">{{ number_format($totalPanen, 1, ',', '.') }} <span class="text-sm font-bold text-slate-400">Kg</span></div>
            <p class="text-xs text-slate-400 mt-1">{{ ($panenList ?? collect())->count() }} catatan panen</p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Nilai Panen</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="text-2xl font-black text-emerald-600">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
            <p class="text-xs text-slate-400 mt-1">Berdasarkan estimasi harga pasar</p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Biaya Operasional</span>
                <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="text-2xl font-black text-rose-600">Rp {{ number_format($totalBiaya, 0, ',', '.') }}</div>
            <p class="text-xs text-slate-400 mt-1">{{ ($biayaList ?? collect())->count() }} transaksi pengeluaran</p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Estimasi Laba Bersih</span>
                <div class="w-8 h-8 rounded-xl {{ $labaRugi >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }} flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </div>
            </div>
            <div class="text-2xl font-black {{ $labaRugi >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                Rp {{ number_format($labaRugi, 0, ',', '.') }}
            </div>
            <p class="text-xs text-slate-400 mt-1">{{ $labaRugi >= 0 ? 'Margin Keuntungan Positif' : 'Pengeluaran melebihi nilai panen' }}</p>
        </div>
    </div>

    {{-- Detail Grid: Panen per Varietas & Biaya per Kategori --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-extrabold text-slate-800 text-base">Produksi Durian per Varietas</h3>
                    <p class="text-xs text-slate-400">Rincian bobot hasil panen dan perkiraan nilai</p>
                </div>
                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-purple-50 text-purple-700">{{ $panenPerVarietas->count() }} Varietas</span>
            </div>

            <div class="space-y-3">
                @forelse($panenPerVarietas as $p)
                <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-100 flex items-center justify-between">
                    <div>
                        <div class="font-extrabold text-slate-800 text-sm">{{ $p->varietas }}</div>
                        <div class="text-xs text-slate-400 mt-0.5">
                            Estimasi Nilai: <span class="text-emerald-700 font-semibold">Rp {{ number_format($p->total_nilai, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-base font-black text-slate-900">{{ number_format($p->total_kg, 1, ',', '.') }}</span>
                        <span class="text-xs font-bold text-slate-500">Kg</span>
                    </div>
                </div>
                @empty
                <div class="text-center py-8 text-slate-400 text-xs font-medium">Belum ada data panen pada periode ini.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-extrabold text-slate-800 text-base">Alokasi Biaya Operasional</h3>
                    <p class="text-xs text-slate-400">Distribusi pengeluaran berdasarkan kategori biaya</p>
                </div>
                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-rose-50 text-rose-700">{{ $biayaPerJenis->count() }} Pos Biaya</span>
            </div>

            <div class="space-y-3">
                @forelse($biayaPerJenis as $b)
                <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-100 flex items-center justify-between">
                    <div>
                        <div class="font-extrabold text-slate-800 text-sm">{{ $b->jenis_biaya }}</div>
                        <div class="text-xs text-slate-400 mt-0.5">
                            @if($totalBiaya > 0)
                                Kontribusi: {{ number_format(($b->total_biaya / $totalBiaya) * 100, 1) }}%
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-base font-black text-rose-600">Rp {{ number_format($b->total_biaya, 0, ',', '.') }}</span>
                    </div>
                </div>
                @empty
                <div class="text-center py-8 text-slate-400 text-xs font-medium">Belum ada pengeluaran pada periode ini.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Ringkasan Keterkaitan per Lahan --}}
    @if(isset($ringkasanPerLahan) && $ringkasanPerLahan->isNotEmpty())
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 mb-8">
        <h3 class="font-extrabold text-slate-800 text-base mb-1">Rekapitulasi per Lahan</h3>
        <p class="text-xs text-slate-400 mb-4">Keterkaitan hasil panen, nilai panen, biaya operasional, laba/rugi, persediaan, dan jadwal pada setiap lahan</p>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left min-w-[760px]">
                <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 uppercase font-bold">
                    <tr>
                        <th class="px-4 py-3">Lahan</th>
                        <th class="px-4 py-3">Pemilik</th>
                        <th class="px-4 py-3">Luas (Ha)</th>
                        <th class="px-4 py-3">Total Panen</th>
                        <th class="px-4 py-3">Nilai Panen</th>
                        <th class="px-4 py-3">Total Biaya</th>
                        <th class="px-4 py-3">Laba / Rugi</th>
                        <th class="px-4 py-3">Persediaan</th>
                        <th class="px-4 py-3">Jadwal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($ringkasanPerLahan as $row)
                    <tr>
                        <td class="px-4 py-3 font-bold text-slate-800">{{ $row->lahan->nama_lahan }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $row->lahan->user?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $row->lahan->luas_ha }} Ha</td>
                        <td class="px-4 py-3 font-bold text-slate-800">{{ number_format($row->total_panen, 1, ',', '.') }} Kg</td>
                        <td class="px-4 py-3 font-bold text-emerald-700">Rp {{ number_format($row->nilai_panen, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 font-bold text-rose-600">Rp {{ number_format($row->total_biaya, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 font-extrabold {{ $row->laba_rugi >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">Rp {{ number_format($row->laba_rugi, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $row->jumlah_stok }} item</td>
                        <td class="px-4 py-3 text-slate-600">{{ $row->jumlah_jadwal }} jadwal</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Rincian Hasil Panen & Biaya Operasional pada Periode Terpilih --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7">
            <h3 class="font-extrabold text-slate-800 text-base mb-1">Rincian Catatan Hasil Panen</h3>
            <p class="text-xs text-slate-400 mb-4">Daftar transaksi panen sesuai periode dan lahan</p>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="px-3 py-2.5">Tanggal</th>
                            <th class="px-3 py-2.5">Lahan</th>
                            <th class="px-3 py-2.5">Varietas</th>
                            <th class="px-3 py-2.5">Jumlah</th>
                            <th class="px-3 py-2.5">Kualitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse(($panenList ?? collect())->take(15) as $p)
                        <tr>
                            <td class="px-3 py-2.5 text-slate-500 whitespace-nowrap">{{ optional($p->tanggal_panen)->format('d/m/Y') }}</td>
                            <td class="px-3 py-2.5 font-semibold text-slate-700">{{ $p->lahan->nama_lahan ?? 'Umum' }}</td>
                            <td class="px-3 py-2.5 font-bold text-slate-800">{{ $p->varietas }}</td>
                            <td class="px-3 py-2.5 font-bold text-slate-900">{{ number_format($p->jumlah_kg, 1, ',', '.') }} {{ $p->satuan ?? 'Kg' }}</td>
                            <td class="px-3 py-2.5 text-slate-600">{{ $p->kualitas ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Tidak ada rincian hasil panen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7">
            <h3 class="font-extrabold text-slate-800 text-base mb-1">Rincian Biaya Operasional</h3>
            <p class="text-xs text-slate-400 mb-4">Daftar pengeluaran kebun sesuai periode dan lahan</p>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="px-3 py-2.5">Tanggal</th>
                            <th class="px-3 py-2.5">Lahan</th>
                            <th class="px-3 py-2.5">Kategori</th>
                            <th class="px-3 py-2.5 text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse(($biayaList ?? collect())->take(15) as $b)
                        <tr>
                            <td class="px-3 py-2.5 text-slate-500 whitespace-nowrap">{{ optional($b->tanggal)->format('d/m/Y') }}</td>
                            <td class="px-3 py-2.5 font-semibold text-slate-700">{{ $b->lahan->nama_lahan ?? 'Umum' }}</td>
                            <td class="px-3 py-2.5 font-bold text-slate-800">{{ $b->kategori_biaya ?: $b->jenis_biaya }}</td>
                            <td class="px-3 py-2.5 font-bold text-rose-600 text-right whitespace-nowrap">Rp {{ number_format($b->jumlah, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-slate-400">Tidak ada rincian biaya operasional.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Rekap Persediaan Kebun & Jadwal Tanam Panen --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7">
            <h3 class="font-extrabold text-slate-800 text-base mb-1">Status Persediaan Kebun</h3>
            <p class="text-xs text-slate-400 mb-4">Daftar stok sarana produksi per lahan</p>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="px-3 py-2.5">Barang</th>
                            <th class="px-3 py-2.5">Lahan</th>
                            <th class="px-3 py-2.5">Kategori</th>
                            <th class="px-3 py-2.5 text-right">Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse(($stokList ?? collect())->take(15) as $s)
                        <tr>
                            <td class="px-3 py-2.5 font-bold text-slate-800">{{ $s->nama_barang }}</td>
                            <td class="px-3 py-2.5 text-slate-600">{{ $s->lahan->nama_lahan ?? 'Umum' }}</td>
                            <td class="px-3 py-2.5 text-slate-600">{{ $s->kategori }}</td>
                            <td class="px-3 py-2.5 font-bold text-right {{ $s->jumlah <= 5 ? 'text-rose-600' : 'text-slate-800' }}">{{ $s->jumlah }} {{ $s->satuan }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-slate-400">Belum ada data persediaan kebun.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7">
            <h3 class="font-extrabold text-slate-800 text-base mb-1">Rekap Jadwal Tanam &amp; Panen</h3>
            <p class="text-xs text-slate-400 mb-4">Agenda varietas durian dan status pelaksanaan</p>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="px-3 py-2.5">Lahan</th>
                            <th class="px-3 py-2.5">Varietas / Aktivitas</th>
                            <th class="px-3 py-2.5">Tanam / Panen</th>
                            <th class="px-3 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse(($jadwalList ?? collect())->take(15) as $j)
                        <tr>
                            <td class="px-3 py-2.5 font-semibold text-slate-700">{{ $j->lahan->nama_lahan ?? 'Umum' }}</td>
                            <td class="px-3 py-2.5 font-bold text-slate-800">{{ $j->varietas_durian ?: $j->jenis_aktivitas }}</td>
                            <td class="px-3 py-2.5 text-slate-500 whitespace-nowrap">
                                {{ optional($j->tanggal_tanam)->format('d/m/Y') ?? optional($j->tanggal)->format('d/m/Y') }}
                                @if($j->tanggal_panen) &rarr; {{ $j->tanggal_panen->format('d/m/Y') }} @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $j->status === 'selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ ucfirst($j->status) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-slate-400">Tidak ada jadwal pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Tren Bulanan --}}
    @if($panenPerBulan->isNotEmpty())
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7">
        <h3 class="font-extrabold text-slate-800 text-base mb-1">Tren Panen Bulanan</h3>
        <p class="text-xs text-slate-400 mb-5">Rekapitulasi total panen buah durian (Kg) per bulan</p>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
            @php
            $bulanNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
            @endphp
            @foreach($panenPerBulan as $pb)
            <div class="p-4 rounded-2xl bg-purple-50/50 border border-purple-100/60 text-center">
                <span class="text-xs font-bold text-purple-700 block uppercase">{{ $bulanNames[$pb->bulan] ?? ('Bln '.$pb->bulan) }}</span>
                <span class="text-lg font-black text-slate-800 mt-1 block">{{ number_format($pb->total_kg, 1) }}</span>
                <span class="text-[11px] font-semibold text-slate-400">Kg</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <script nonce="{{ $cspNonce ?? '' }}">
        document.addEventListener('DOMContentLoaded', function () {
            var btnPrint = document.getElementById('btn_cetak_laporan');
            if (btnPrint) {
                btnPrint.addEventListener('click', function () {
                    window.print();
                });
            }
            var periodeSel = document.getElementById('laporan_periode');
            var dariInp = document.getElementById('laporan_dari');
            var sampaiInp = document.getElementById('laporan_sampai');
            if (periodeSel && dariInp && sampaiInp) {
                var setCustom = function () {
                    if (dariInp.value || sampaiInp.value) {
                        periodeSel.value = 'kustom';
                    }
                };
                dariInp.addEventListener('change', setCustom);
                sampaiInp.addEventListener('change', setCustom);
                periodeSel.addEventListener('change', function () {
                    if (this.value !== 'kustom') {
                        dariInp.value = '';
                        sampaiInp.value = '';
                    }
                });
            }
        });
    </script>
</x-dynamic-component>
