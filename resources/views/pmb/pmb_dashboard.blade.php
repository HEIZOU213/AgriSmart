@php $menuItems = $menuItems ?? []; @endphp
<x-portal-layout portalName="Pembibitan" pageTitle="Pembibitan" :menuItems="$menuItems">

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
                Kelola siklus persemaian bibit, pantau kondisi kesehatan, jadwalkan perawatan rutin, dan siapkan bibit unggul Anda untuk ditanam.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('portal.pembibitan.pengadaan.create') }}" 
               class="inline-flex items-center justify-center px-4 py-2.5 bg-green-800 hover:bg-green-900 text-white text-xs sm:text-sm font-bold rounded-xl transition-colors border border-green-500 shadow-sm">
                + Pengadaan Bibit
            </a>
            <a href="{{ route('portal.pembibitan.bibit.create') }}" 
               class="inline-flex items-center justify-center px-5 py-2.5 bg-white text-green-800 hover:bg-green-50 text-xs sm:text-sm font-extrabold rounded-xl transition-colors shadow-sm">
                + Tambah Bibit
            </a>
        </div>
    </div>
</div>

{{-- 5 Kartu Statistik Interaktif (Clean: tanpa ikon dekoratif) --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
    <a href="{{ route('portal.pembibitan.bibit.index') }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-green-400 transition-colors group flex flex-col justify-between">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Bibit</span>
            <span class="text-xs text-slate-400 group-hover:text-green-600 transition-colors font-semibold">Lihat &rarr;</span>
        </div>
        <div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($stats['total_bibit'], 0, ',', '.') }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Total Bibit Hidup</div>
        </div>
    </a>

    <a href="{{ route('portal.pembibitan.bibit.index', ['status' => 'aktif']) }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-green-400 transition-colors group flex flex-col justify-between">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-green-600 uppercase tracking-wider">Aktif</span>
            <span class="text-xs text-slate-400 group-hover:text-green-600 transition-colors font-semibold">Lihat &rarr;</span>
        </div>
        <div>
            <div class="text-2xl sm:text-3xl font-extrabold text-green-700 tracking-tight">{{ number_format($stats['bibit_aktif'], 0, ',', '.') }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Fase Persemaian Aktif</div>
        </div>
    </a>

    <a href="{{ route('portal.pembibitan.bibit.index', ['kondisi' => 'sehat']) }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-green-400 transition-colors group flex flex-col justify-between">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-green-600 uppercase tracking-wider">Sehat</span>
            <span class="text-xs text-slate-400 group-hover:text-green-600 transition-colors font-semibold">Lihat &rarr;</span>
        </div>
        <div>
            <div class="text-2xl sm:text-3xl font-extrabold text-green-700 tracking-tight">{{ number_format($stats['bibit_sehat'], 0, ',', '.') }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Kondisi Sehat Prima</div>
        </div>
    </a>

    <a href="{{ route('portal.pembibitan.bibit.index', ['status' => 'perawatan']) }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-amber-400 transition-colors group flex flex-col justify-between">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Perawatan</span>
            <span class="text-xs text-slate-400 group-hover:text-amber-700 transition-colors font-semibold">Lihat &rarr;</span>
        </div>
        <div>
            <div class="text-2xl sm:text-3xl font-extrabold text-amber-700 tracking-tight">{{ number_format($stats['bibit_perawatan'], 0, ',', '.') }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Dalam Perawatan Khusus</div>
        </div>
    </a>

    <a href="{{ route('portal.pembibitan.bibit.index', ['status' => 'siap_tanam']) }}" 
       class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:border-blue-400 transition-colors group flex flex-col justify-between col-span-2 sm:col-span-1">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-blue-600 uppercase tracking-wider">Siap Tanam</span>
            <span class="text-xs text-slate-400 group-hover:text-blue-600 transition-colors font-semibold">Tanam &rarr;</span>
        </div>
        <div>
            <div class="text-2xl sm:text-3xl font-extrabold text-blue-700 tracking-tight">{{ number_format($stats['bibit_siap_tanam'], 0, ',', '.') }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Siap Pindah ke Lahan</div>
        </div>
    </a>
</div>

{{-- Main Grid --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

    {{-- KARTU 1: Jadwal Perawatan (Hari Ini & Perlu Tindakan) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Jadwal Perawatan Perlu Tindakan</h3>
                    <p class="text-xs text-slate-400">Jadwal yang belum diselesaikan</p>
                </div>
                <a href="{{ route('portal.pembibitan.jadwal.index') }}" class="text-xs text-green-600 font-bold hover:underline">Lihat Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($jadwalHariIni as $j)
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 group">
                    <div class="flex items-start gap-3 min-w-0">
                        @php
                            $isOverdue = $j->tanggal_jadwal && $j->tanggal_jadwal->isPast() && !$j->tanggal_jadwal->isToday();
                            $isToday = $j->tanggal_jadwal && $j->tanggal_jadwal->isToday();
                        @endphp
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $isOverdue ? 'bg-red-500' : ($isToday ? 'bg-green-600' : 'bg-blue-500') }}"></span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-800 truncate group-hover:text-green-700 transition-colors">{{ $j->jenis_perawatan }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Bibit: <span class="font-semibold text-slate-700">{{ $j->bibit->nama_varietas ?? 'Bibit #' . $j->bibit_id }}</span> 
                                <span class="text-slate-400">({{ $j->bibit->kode_bibit ?? '-' }})</span>
                            </p>
                            <div class="mt-1 flex items-center gap-2">
                                @if($isOverdue)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-red-100 text-red-700">Terlewat ({{ $j->tanggal_jadwal->format('d M Y') }})</span>
                                @elseif($isToday)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-green-100 text-green-800">Hari Ini</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600">{{ $j->tanggal_jadwal ? $j->tanggal_jadwal->format('d M Y') : '-' }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <form action="{{ route('portal.pembibitan.jadwal.selesai', $j) }}" method="POST" class="inline">
                            @csrf @method('PATCH')
                            <button type="submit" title="Tandai Selesai"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-green-50 hover:bg-green-600 text-green-700 hover:text-white rounded-lg text-xs font-bold transition-colors">
                                Selesai
                            </button>
                        </form>
                        <a href="{{ route('portal.pembibitan.jadwal.edit', $j) }}" 
                           class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition-colors">
                            Edit
                        </a>
                        <form action="{{ route('portal.pembibitan.jadwal.destroy', $j) }}" method="POST" class="inline" data-confirm="Hapus jadwal perawatan ini?">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="px-2.5 py-1.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white rounded-lg text-xs font-semibold transition-colors">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="text-center py-8">
                    <p class="text-xs font-semibold text-slate-500">Tidak ada jadwal perawatan yang tertunda.</p>
                    <a href="{{ route('portal.pembibitan.jadwal.create') }}" class="inline-block mt-3 text-xs font-bold text-green-600 hover:underline">Buat Jadwal Baru</a>
                </div>
                @endforelse
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100">
            <a href="{{ route('portal.pembibitan.jadwal.create') }}" class="w-full py-2.5 rounded-xl border border-dashed border-slate-300 hover:border-green-500 text-slate-600 hover:text-green-700 text-xs font-bold flex items-center justify-center transition-colors">
                + Tambah Jadwal Perawatan Bibit
            </a>
        </div>
    </div>

    {{-- KARTU 2: Bibit Perhatian Khusus --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Bibit Perlu Perhatian</h3>
                    <p class="text-xs text-red-600 font-medium">Kondisi kritis atau kurang sehat</p>
                </div>
                <a href="{{ route('portal.pembibitan.bibit.index', ['kondisi' => 'kritis']) }}" class="text-xs text-red-600 font-bold hover:underline">Kelola Data</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($bibitPerhatian as $b)
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $b->kondisi === 'kritis' ? 'bg-red-500' : 'bg-amber-500' }}"></span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-800 truncate">{{ $b->nama_varietas }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">Kode: <span class="font-mono text-slate-700 font-bold">{{ $b->kode_bibit }}</span>@if($b->jumlah > 1) &bull; Stok: <span class="font-bold text-slate-700">{{ $b->jumlah }}</span> bibit @elseif($b->tanggal_semai) &bull; Semai {{ $b->tanggal_semai->format('d M Y') }} @endif</p>
                            <div class="mt-1">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ $b->kondisi === 'kritis' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">
                                    Kondisi: {{ ucfirst(str_replace('_', ' ', $b->kondisi)) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <a href="{{ route('portal.pembibitan.monitoring.create', ['bibit_id' => $b->id]) }}" 
                           class="px-2.5 py-1.5 bg-green-50 hover:bg-green-600 text-green-700 hover:text-white rounded-lg text-xs font-bold transition-colors" title="Catat Monitoring untuk bibit ini">
                            Monitoring
                        </a>
                        <a href="{{ route('portal.pembibitan.bibit.edit', $b) }}" 
                           class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition-colors">
                            Edit
                        </a>
                        <form action="{{ route('portal.pembibitan.bibit.destroy', $b) }}" method="POST" class="inline" data-confirm="Hapus data bibit ini?">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="px-2.5 py-1.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white rounded-lg text-xs font-semibold transition-colors">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="text-center py-8">
                    <p class="text-xs font-bold text-slate-700">Kondisi Bibit Sangat Baik</p>
                    <p class="text-xs text-slate-400 mt-0.5">Tidak ada bibit dalam kondisi kritis atau sakit.</p>
                </div>
                @endforelse
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100">
            <a href="{{ route('portal.pembibitan.monitoring.create') }}" class="w-full py-2.5 rounded-xl border border-dashed border-slate-300 hover:border-green-500 text-slate-600 hover:text-green-700 text-xs font-bold flex items-center justify-center transition-colors">
                + Catat Pemeriksaan Monitoring Bibit
            </a>
        </div>
    </div>

    {{-- KARTU 3: Monitoring Terbaru --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Monitoring Perkembangan Terbaru</h3>
                    <p class="text-xs text-slate-400">Catatan tinggi & kondisi terkini bibit</p>
                </div>
                <a href="{{ route('portal.pembibitan.monitoring.index') }}" class="text-xs text-green-600 font-bold hover:underline">Lihat Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($aktivitasTerbaru as $m)
                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $m->kondisi === 'sehat' ? 'bg-green-600' : ($m->kondisi === 'kritis' ? 'bg-red-500' : 'bg-amber-500') }}"></span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-800 truncate">
                                {{ $m->bibit->nama_varietas ?? 'Bibit #' . $m->bibit_id }}
                                <span class="text-xs font-normal text-slate-400">({{ $m->bibit->kode_bibit ?? '-' }})</span>
                            </p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Kondisi: <span class="font-semibold text-slate-700 capitalize">{{ str_replace('_',' ',$m->kondisi) }}</span>
                                &bull; {{ $m->tanggal ? \Carbon\Carbon::parse($m->tanggal)->format('d M Y') : '-' }}
                            </p>
                            @if($m->catatan)
                                <p class="text-[11px] text-slate-400 mt-0.5 italic truncate">"{{ $m->catatan }}"</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        @if($m->tinggi_cm)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-extrabold bg-slate-50 text-slate-700 border border-slate-100">
                            {{ $m->tinggi_cm }} cm
                        </span>
                        @endif
                        <a href="{{ route('portal.pembibitan.monitoring.edit', $m) }}" 
                           class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition-colors">
                            Edit
                        </a>
                        <form action="{{ route('portal.pembibitan.monitoring.destroy', $m) }}" method="POST" class="inline" data-confirm="Hapus data monitoring ini?">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="px-2.5 py-1.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white rounded-lg text-xs font-semibold transition-colors">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="text-center py-8">
                    <p class="text-xs text-slate-400">Belum ada riwayat monitoring bibit.</p>
                </div>
                @endforelse
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100">
            <a href="{{ route('portal.pembibitan.monitoring.create') }}" class="text-xs font-bold text-green-600 hover:text-green-700 flex items-center justify-center gap-1.5">
                Input Data Monitoring Bibit Baru
            </a>
        </div>
    </div>

    {{-- KARTU 4: Riwayat Pengadaan Terbaru & Pintasan --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Pengadaan Bibit Terkini</h3>
                    <p class="text-xs text-slate-400">Pencatatan bibit masuk & supplier</p>
                </div>
                <a href="{{ route('portal.pembibitan.pengadaan.index') }}" class="text-xs text-green-600 font-bold hover:underline">Lihat Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($pengadaanTerbaru as $p)
                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-800 truncate">{{ $p->nama_varietas }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">Supplier: <span class="font-semibold text-slate-700">{{ $p->nama_supplier }}</span> &bull; {{ \Carbon\Carbon::parse($p->tanggal)->format('d M Y') }}</p>
                    </div>
                    <div class="flex items-center gap-3 flex-shrink-0">
                        <div class="text-right">
                            <span class="inline-block font-extrabold text-sm text-green-700">+{{ $p->jumlah }} Bibit</span>
                            <div class="text-[11px] text-slate-400">Rp {{ number_format($p->jumlah * $p->harga_satuan, 0, ',', '.') }}</div>
                        </div>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('portal.pembibitan.pengadaan.edit', $p) }}" 
                               class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition-colors">
                                Edit
                            </a>
                            <form action="{{ route('portal.pembibitan.pengadaan.destroy', $p) }}" method="POST" class="inline" data-confirm="Hapus data pengadaan ini?">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        class="px-2.5 py-1.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white rounded-lg text-xs font-semibold transition-colors">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @empty
                <div class="text-center py-8">
                    <p class="text-xs text-slate-400">Belum ada catatan pengadaan bibit.</p>
                </div>
                @endforelse
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
            <a href="{{ route('portal.pembibitan.pengadaan.create') }}" class="text-xs font-bold text-green-600 hover:text-green-700 flex items-center gap-1">
                Catat Pengadaan Baru
            </a>
            <a href="{{ route('portal.pembibitan.laporan') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800 flex items-center gap-1">
                Buka Laporan &rarr;
            </a>
        </div>
    </div>
</div>

{{-- Akses Cepat (Quick Access Grid) --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h3 class="font-extrabold text-slate-800 text-lg">Pintasan & Akses Cepat</h3>
            <p class="text-xs text-slate-400 mt-0.5">Menu pintasan untuk alur kerja operasional pembibitan</p>
        </div>
        <span class="text-xs px-3 py-1 bg-slate-100 text-slate-600 font-bold rounded-full">5 Menu Utama</span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        {{-- 1. Tambah Bibit --}}
        <a href="{{ route('portal.pembibitan.bibit.create') }}" 
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 21V10m0 0c0-3.5 2.5-6 6-6-.5 3.5-2.5 6-6 6zm0 3c0-3-2.2-5-5.5-5 .4 3 2.3 5 5.5 5z"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Tambah Bibit</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Registrasi batch bibit baru</span>
            </div>
        </a>

        {{-- 2. Catat Monitoring --}}
        <a href="{{ route('portal.pembibitan.monitoring.create') }}" 
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Monitoring</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Catat kondisi & tinggi bibit</span>
            </div>
        </a>

        {{-- 3. Buat Jadwal --}}
        <a href="{{ route('portal.pembibitan.jadwal.create') }}" 
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Buat Jadwal</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Jadwalkan siram & pupuk</span>
            </div>
        </a>

        {{-- 4. Pengadaan Bibit --}}
        <a href="{{ route('portal.pembibitan.pengadaan.create') }}" 
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Pengadaan</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Beli dari supplier bibit</span>
            </div>
        </a>

        {{-- 5. Laporan & Statistik --}}
        <a href="{{ route('portal.pembibitan.laporan') }}" 
           class="p-5 rounded-2xl bg-slate-50 hover:bg-green-50 border border-slate-200 hover:border-green-300 transition-colors group flex flex-col justify-between col-span-2 sm:col-span-1">
            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-green-600 flex items-center justify-center mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <div>
                <span class="block text-sm font-extrabold text-slate-900 group-hover:text-green-700">Laporan</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Statistik & rekap persemaian</span>
            </div>
        </a>
    </div>
</div>

</x-portal-layout>
