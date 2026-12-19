@php $menuItems = $menuItems ?? []; @endphp
<x-portal-layout portalName="Manajemen Kebun" pageTitle="Manajemen Kebun" :menuItems="$menuItems">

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

{{-- Header Banner (Solid Clean) --}}
<div class="bg-green-700 rounded-2xl p-6 sm:p-8 text-white shadow-sm border border-green-800 mb-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Selamat Datang, {{ Auth::user()->name }}!</h1>
            <p class="text-green-100 text-sm mt-1.5 max-w-xl">
                Pantau kondisi seluruh blok lahan, inventaris saprotan, catatan hasil panen terintegrasi, dan efisiensi biaya operasional kebun Anda secara akurat.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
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

{{-- 5 Kartu Statistik Interaktif (Clean: tanpa ikon dekoratif) --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
    {{-- 1. Total Lahan & Luas --}}
    <a href="{{ route('portal.manajemen.lahan.index') }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-green-400 transition-colors group flex flex-col justify-between">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Lahan</span>
            <span class="text-xs text-slate-400 group-hover:text-green-600 transition-colors font-semibold">Lihat &rarr;</span>
        </div>
        <div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $stats['total_lahan'] }} <span class="text-xs font-semibold text-slate-400">Blok</span></div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Total Luas: {{ number_format($stats['total_luas_ha'], 2, ',', '.') }} Ha</div>
        </div>
    </a>

    {{-- 2. Total Pohon di Kebun --}}
    <a href="{{ route('portal.pertumbuhan.pohon.index') }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-green-400 transition-colors group flex flex-col justify-between">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-green-600 uppercase tracking-wider">Populasi</span>
            <span class="text-xs text-slate-400 group-hover:text-green-600 transition-colors font-semibold">Lihat &rarr;</span>
        </div>
        <div>
            <div class="text-2xl sm:text-3xl font-extrabold text-green-700 tracking-tight">{{ number_format($stats['total_pohon'], 0, ',', '.') }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Pohon Durian di Lahan</div>
        </div>
    </a>

    {{-- 3. Total Panen & Pendapatan --}}
    <a href="{{ route('portal.manajemen.panen.index') }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-green-400 transition-colors group flex flex-col justify-between">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-green-600 uppercase tracking-wider">Total Panen</span>
            <span class="text-xs text-slate-400 group-hover:text-green-600 transition-colors font-semibold">Lihat &rarr;</span>
        </div>
        <div>
            <div class="text-2xl sm:text-3xl font-extrabold text-green-700 tracking-tight">{{ number_format($stats['total_panen_kg'], 1, ',', '.') }} <span class="text-xs font-semibold text-slate-400">Kg</span></div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Bulan ini: Rp {{ number_format($stats['pendapatan_panen'], 0, ',', '.') }}</div>
        </div>
    </a>

    {{-- 4. Biaya Operasional Bulan Ini --}}
    <a href="{{ route('portal.manajemen.biaya.index') }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-amber-400 transition-colors group flex flex-col justify-between">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Biaya</span>
            <span class="text-xs text-slate-400 group-hover:text-amber-700 transition-colors font-semibold">Lihat &rarr;</span>
        </div>
        <div>
            <div class="text-xl sm:text-2xl font-extrabold text-amber-700 tracking-tight">Rp {{ number_format($stats['biaya_bulan_ini'], 0, ',', '.') }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Biaya Operasional Bln Ini</div>
        </div>
    </a>

    {{-- 5. Jadwal Kebun Tertunda --}}
    <a href="{{ route('portal.manajemen.jadwal.index') }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-blue-400 transition-colors group flex flex-col justify-between col-span-2 sm:col-span-1">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-blue-600 uppercase tracking-wider">Jadwal</span>
            <span class="text-xs text-slate-400 group-hover:text-blue-600 transition-colors font-semibold">Lihat &rarr;</span>
        </div>
        <div>
            <div class="text-2xl sm:text-3xl font-extrabold text-blue-700 tracking-tight">{{ $stats['jadwal_pending'] }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Jadwal Perlu Dilakukan</div>
        </div>
    </a>
</div>

{{-- Main Content Grid: Jadwal & Panen Terbaru --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    {{-- Jadwal Kebun Mendatang --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Jadwal Kebun Perlu Tindakan</h3>
                    <p class="text-xs text-slate-400">Kegiatan operasional pending yang terdekat</p>
                </div>
                <a href="{{ route('portal.manajemen.jadwal.index') }}" class="text-xs font-bold text-green-600 hover:underline">Lihat Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($jadwalMendatang as $j)
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-slate-800 text-sm truncate">{{ $j->jenis_aktivitas }}</div>
                        <div class="flex items-center gap-2 mt-1 text-xs text-slate-500 font-medium">
                            <span class="text-green-700 font-semibold">{{ $j->lahan->nama_lahan ?? 'Semua Lahan' }}</span>
                            <span>&bull;</span>
                            <span>{{ $j->tanggal ? $j->tanggal->format('d M Y') : '-' }}</span>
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
                    <p class="text-xs text-slate-400">Pencatatan buah durian yang siap dipasarkan</p>
                </div>
                <a href="{{ route('portal.manajemen.panen.index') }}" class="text-xs font-bold text-green-600 hover:underline">Lihat Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($panenTerbaru as $p)
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-slate-800 text-sm flex items-center gap-2">
                            <span>{{ $p->varietas }}</span>
                            @if($p->pohon)
                                <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-green-100 text-green-800">{{ $p->pohon->kode_pohon }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 mt-1 text-xs text-slate-500 font-medium">
                            <span>{{ $p->lahan->nama_lahan ?? 'Kebun Utama' }}</span>
                            <span>&bull;</span>
                            <span class="font-bold text-slate-700">{{ number_format($p->jumlah_kg, 1, ',', '.') }} Kg</span>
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
                    <p class="text-xs text-slate-400">Status kesiapan dan populasi pohon per blok</p>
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

    {{-- Peringatan Stok Operasional (Sisa <= 5) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Peringatan Stok Operasional</h3>
                    <p class="text-xs text-slate-400">Saprotan & perlengkapan yang menipis (Sisa &le; 5)</p>
                </div>
                <a href="{{ route('portal.manajemen.stok.index') }}" class="text-xs font-bold text-green-600 hover:underline">Inventaris Stok</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($stokMenipis as $s)
                <div class="py-3.5 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800 text-sm">{{ $s->nama_barang }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Kategori: {{ $s->kategori }}</div>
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
                    <p class="text-xs font-bold text-slate-700">Stok Sarana Produksi Aman</p>
                    <p class="text-xs text-slate-400 mt-0.5">Semua persediaan dalam kondisi cukup.</p>
                </div>
                @endforelse
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-slate-100">
            <a href="{{ route('portal.manajemen.stok.create') }}" class="text-xs font-bold text-green-600 hover:text-green-700 flex items-center justify-center">
                Tambah Stok Saprotan Baru
            </a>
        </div>
    </div>
</div>

{{-- Akses Cepat (Quick Access Grid) --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h3 class="font-extrabold text-slate-800 text-lg">Pintasan & Akses Cepat</h3>
            <p class="text-xs text-slate-400 mt-0.5">Menu pintasan untuk alur kerja operasional manajemen kebun</p>
        </div>
        <span class="text-xs px-3 py-1 bg-slate-100 text-slate-600 font-bold rounded-full">5 Menu Utama</span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        {{-- 1. Catat Panen --}}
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

        {{-- 2. Buat Jadwal --}}
        <a href="{{ route('portal.manajemen.jadwal.create') }}" 
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Buat Jadwal</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Agenda kegiatan rutin kebun</span>
            </div>
        </a>

        {{-- 3. Catat Biaya --}}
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

        {{-- 4. Kelola Lahan --}}
        <a href="{{ route('portal.manajemen.lahan.index') }}" 
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Data Lahan</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Blok lahan & inventaris kebun</span>
            </div>
        </a>

        {{-- 5. Laporan --}}
        <a href="{{ route('portal.manajemen.laporan') }}" 
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between col-span-2 sm:col-span-1">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Laporan</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Rekap panen & keuangan kebun</span>
            </div>
        </a>
    </div>
</div>
</x-portal-layout>
