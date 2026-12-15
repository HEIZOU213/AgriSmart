<x-admin-layout>
    {{-- Memastikan Font Plus Jakarta Sans --}}
    @push('styles')
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Plus Jakarta Sans', sans-serif; }
        </style>
    @endpush

    <div class="space-y-8 py-4">
        
        {{-- 1. HEADER SECTION --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6" data-aos="fade-down">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-green-50 text-green-700 text-xs font-bold uppercase tracking-widest border border-green-100 mb-2">
                    Admin Panel
                </div>
                <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight">
                    Halo, <span class="text-green-600">{{ Auth::user()->name }}</span> 
                </h2>
                <p class="text-slate-500 mt-2 text-lg font-medium">
                    Pantau pertumbuhan ekosistem AgriSmart hari ini.
                </p>
            </div>

            {{-- Live Date Badge --}}
            <div class="flex items-center gap-3 bg-white px-5 py-3 rounded-2xl shadow-sm border border-slate-100">
                <span class="relative flex h-3 w-3">
                  <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
                </span>
                <div class="flex flex-col">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Live Update</span>
                    <span class="text-sm font-bold text-slate-800">{{ now()->format('d M Y') }}</span>
                </div>
            </div>
        </div>

        {{-- 1.5 RINGKASAN AUDIT TRAIL & PEMBIBITAN --}}
        @if(isset($auditStats))
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-emerald-100">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Monitoring Audit Trail & Pembibitan</h3>
                    <p class="text-xs text-slate-500">Ringkasan aktivitas pengguna, keamanan login, dan pendataan bibit durian</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('notifikasi.index') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                        Notifikasi ({{ $auditStats['unread_notif'] }})
                    </a>
                    <a href="{{ route('admin.audit-trail.index') }}" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                        Buka Audit Trail &rarr;
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[11px] font-bold text-slate-400 uppercase">Total Log Audit</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ number_format($auditStats['total_logs']) }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-green-50 border border-green-100">
                    <p class="text-[11px] font-bold text-green-700 uppercase">Aktivitas Hari Ini</p>
                    <p class="text-2xl font-black text-green-800 mt-1">{{ number_format($auditStats['logs_hari_ini']) }}</p>
                </div>
                <div class="p-4 rounded-2xl {{ $auditStats['login_gagal_24j'] > 0 ? 'bg-red-50 border-red-200' : 'bg-slate-50 border-slate-100' }} border">
                    <p class="text-[11px] font-bold {{ $auditStats['login_gagal_24j'] > 0 ? 'text-red-600' : 'text-slate-400' }} uppercase">Login Gagal (24J)</p>
                    <p class="text-2xl font-black {{ $auditStats['login_gagal_24j'] > 0 ? 'text-red-700' : 'text-slate-700' }} mt-1">{{ number_format($auditStats['login_gagal_24j']) }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-100">
                    <p class="text-[11px] font-bold text-emerald-700 uppercase">Total Data Bibit</p>
                    <p class="text-2xl font-black text-emerald-800 mt-1">{{ number_format($auditStats['total_bibit']) }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-teal-50 border border-teal-100 col-span-2 sm:col-span-1">
                    <p class="text-[11px] font-bold text-teal-700 uppercase">Okulasi Berhasil</p>
                    <p class="text-2xl font-black text-teal-800 mt-1">{{ number_format($auditStats['okulasi_berhasil']) }}</p>
                </div>
            </div>
        </div>
        @endif

        {{-- 2. STATS OVERVIEW --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            
            {{-- Card 1: Total User (Indigo -> Slate/Green Mix) --}}
            <div class="group bg-white rounded-3xl p-6 shadow-lg shadow-green-900/5 border border-white hover:border-green-200 transition-all duration-300 hover:-translate-y-1 relative overflow-hidden" data-aos="fade-up" data-aos-delay="0">
                <div class="absolute top-0 right-0 w-24 h-24 bg-green-50 rounded-full mix-blend-multiply filter blur-xl opacity-70 -mr-6 -mt-6 transition-all group-hover:scale-110"></div>
                
                <div class="relative z-10">
                    <div class="flex justify-between items-start mb-4">
                        <div class="w-12 h-12 bg-green-50 rounded-2xl flex items-center justify-center text-green-600 group-hover:bg-green-600 group-hover:text-white transition-colors duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                        </div>
                        <span class="px-2 py-1 bg-slate-50 rounded-lg text-xs font-bold text-slate-500">Total</span>
                    </div>
                    
                    <h3 class="text-3xl font-black text-slate-800 mb-1">{{ $stats['total_users'] }}</h3>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-wider">Pengguna Terdaftar</p>
                </div>
            </div>

            {{-- Card 2: Mitra Pekebun (Emerald) --}}
            <div class="group bg-white rounded-3xl p-6 shadow-lg shadow-green-900/5 border border-white hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1 relative overflow-hidden" data-aos="fade-up" data-aos-delay="100">
                <div class="absolute top-0 right-0 w-24 h-24 bg-emerald-50 rounded-full mix-blend-multiply filter blur-xl opacity-70 -mr-6 -mt-6 transition-all group-hover:scale-110"></div>
                
                <div class="relative z-10">
                    <div class="flex justify-between items-start mb-4">
                        <div class="w-12 h-12 bg-emerald-50 rounded-2xl flex items-center justify-center text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-colors duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <span class="px-2 py-1 bg-emerald-50 text-emerald-600 rounded-lg text-xs font-bold">Produsen</span>
                    </div>
                    
                    <h3 class="text-3xl font-black text-slate-800 mb-1">{{ $stats['total_petani'] }}</h3>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-wider">Mitra Pekebun</p>
                </div>
            </div>

            {{-- Card 3: Konsumen (Teal) --}}
            <div class="group bg-white rounded-3xl p-6 shadow-lg shadow-green-900/5 border border-white hover:border-green-200 transition-all duration-300 hover:-translate-y-1 relative overflow-hidden" data-aos="fade-up" data-aos-delay="200">
                <div class="absolute top-0 right-0 w-24 h-24 bg-teal-50 rounded-full mix-blend-multiply filter blur-xl opacity-70 -mr-6 -mt-6 transition-all group-hover:scale-110"></div>
                
                <div class="relative z-10">
                    <div class="flex justify-between items-start mb-4">
                        <div class="w-12 h-12 bg-green-50 rounded-2xl flex items-center justify-center text-green-600 group-hover:bg-green-600 group-hover:text-white transition-colors duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                        </div>
                        <span class="px-2 py-1 bg-green-50 text-green-600 rounded-lg text-xs font-bold">Pembeli</span>
                    </div>
                    
                    <h3 class="text-3xl font-black text-slate-800 mb-1">{{ $stats['total_konsumen'] }}</h3>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-wider">Konsumen Aktif</p>
                </div>
            </div>

            {{-- Card 4: Artikel (Sky/Blue) --}}
            <div class="group bg-white rounded-3xl p-6 shadow-lg shadow-green-900/5 border border-white hover:border-green-200 transition-all duration-300 hover:-translate-y-1 relative overflow-hidden" data-aos="fade-up" data-aos-delay="300">
                <div class="absolute top-0 right-0 w-24 h-24 bg-sky-50 rounded-full mix-blend-multiply filter blur-xl opacity-70 -mr-6 -mt-6 transition-all group-hover:scale-110"></div>
                
                <div class="relative z-10">
                    <div class="flex justify-between items-start mb-4">
                        <div class="w-12 h-12 bg-green-50 rounded-2xl flex items-center justify-center text-green-600 group-hover:bg-green-600 group-hover:text-white transition-colors duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
                        </div>
                        <span class="px-2 py-1 bg-green-50 text-green-600 rounded-lg text-xs font-bold">Literasi</span>
                    </div>
                    
                    <h3 class="text-3xl font-black text-slate-800 mb-1">{{ $stats['total_konten_edukasi'] }}</h3>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-wider">Artikel Edukasi</p>
                </div>
            </div>

        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    
    <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
        <div>
            <h3 class="text-sm text-slate-500 font-medium uppercase tracking-wider">Keuntungan AgriSmart</h3>
            <p class="text-3xl text-slate-900 font-black mt-1">
                Rp {{ number_format($stats['pendapatan_bersih'], 0, ',', '.') }}
            </p>
            <p class="text-xs mt-2 text-slate-400">Total dari 06% komisi transaksi sukses</p>
        </div>
        <div class="p-3 bg-green-50 rounded-xl">
            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
    </div>

    <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
        <div>
            <h3 class="text-sm text-slate-500 font-medium uppercase tracking-wider">Volume Transaksi Marketplace</h3>
            <p class="text-3xl text-slate-900 font-black mt-1">
                Rp {{ number_format($stats['volume_transaksi'], 0, ',', '.') }}
            </p>
            <p class="text-xs mt-2 text-slate-400">Total perputaran transaksi berhasil di AgriSmart</p>
        </div>
        <div class="p-3 bg-emerald-50 rounded-xl">
            <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
        </div>
    </div>

</div>

<div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Monitoring Audit Trail &amp; Pembibitan</h2>
            <p class="text-sm text-slate-500 mt-0.5">Ringkasan keamanan aktivitas pengguna, pembibitan durian, serta notifikasi peringatan sistem.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('notifikasi.index') }}" class="px-4 py-2 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold transition">
                Notifikasi ({{ $auditStats['unread_notif'] ?? 0 }} Belum Dibaca)
            </a>
            <a href="{{ route('admin.audit-trail.index') }}" class="px-4 py-2 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-bold transition shadow-sm">
                Buka Audit Trail &rarr;
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Log Audit</div>
            <div class="text-2xl font-black text-slate-800 mt-1">{{ $auditStats['total_logs'] ?? 0 }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200">
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Aktivitas Hari Ini</div>
            <div class="text-2xl font-black text-emerald-800 mt-1">{{ $auditStats['logs_hari_ini'] ?? 0 }}</div>
        </div>
        <div class="p-4 rounded-2xl {{ ($auditStats['login_gagal_24j'] ?? 0) > 0 ? 'bg-red-50 border-red-200' : 'bg-slate-50 border-slate-200' }} border">
            <div class="text-[11px] font-bold uppercase tracking-wider {{ ($auditStats['login_gagal_24j'] ?? 0) > 0 ? 'text-red-700' : 'text-slate-500' }}">Login Gagal (24j)</div>
            <div class="text-2xl font-black {{ ($auditStats['login_gagal_24j'] ?? 0) > 0 ? 'text-red-700' : 'text-slate-800' }} mt-1">{{ $auditStats['login_gagal_24j'] ?? 0 }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-green-50 border border-green-200">
            <div class="text-[11px] font-bold uppercase tracking-wider text-green-700">Total Batch Bibit</div>
            <div class="text-2xl font-black text-green-800 mt-1">{{ $auditStats['total_bibit'] ?? 0 }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-teal-50 border border-teal-200">
            <div class="text-[11px] font-bold uppercase tracking-wider text-teal-700">Okulasi Berhasil</div>
            <div class="text-2xl font-black text-teal-800 mt-1">{{ $auditStats['okulasi_berhasil'] ?? 0 }}</div>
        </div>
        <div class="p-4 rounded-2xl {{ ($auditStats['unread_notif'] ?? 0) > 0 ? 'bg-amber-50 border-amber-200' : 'bg-slate-50 border-slate-200' }} border">
            <div class="text-[11px] font-bold uppercase tracking-wider {{ ($auditStats['unread_notif'] ?? 0) > 0 ? 'text-amber-700' : 'text-slate-500' }}">Notifikasi Baru</div>
            <div class="text-2xl font-black {{ ($auditStats['unread_notif'] ?? 0) > 0 ? 'text-amber-800' : 'text-slate-800' }} mt-1">{{ $auditStats['unread_notif'] ?? 0 }}</div>
        </div>
    </div>
</div>

    </div>
</x-admin-layout>

