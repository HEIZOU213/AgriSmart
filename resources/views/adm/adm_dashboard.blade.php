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
            <div class="flex items-center gap-3 bg-white px-4 py-2.5 rounded-2xl shadow-sm border border-slate-200">
                <span class="relative flex h-2.5 w-2.5">
                  <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-green-600"></span>
                </span>
                <div class="flex flex-col">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Live Update</span>
                    <span class="text-xs sm:text-sm font-bold text-slate-800">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                </div>
            </div>
        </div>

        {{-- 1.5 RINGKASAN AUDIT TRAIL & PEMBIBITAN --}}
        @if(isset($auditStats))
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Monitoring Audit Trail &amp; Pembibitan</h3>
                    <p class="text-xs text-slate-500">Ringkasan aktivitas pengguna, keamanan login, pendataan bibit durian, dan notifikasi sistem</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('notifikasi.index') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                        Notifikasi ({{ $auditStats['unread_notif'] ?? 0 }} Belum Dibaca)
                    </a>
                    <a href="{{ route('admin.audit-trail.index') }}" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                        Buka Audit Trail &rarr;
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <p class="text-[11px] font-bold text-slate-500 uppercase">Total Log Audit</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ number_format($auditStats['total_logs'] ?? 0) }}</p>
                </div>
                <div class="p-4 rounded-xl bg-green-50 border border-green-200">
                    <p class="text-[11px] font-bold text-green-700 uppercase">Aktivitas Hari Ini</p>
                    <p class="text-2xl font-black text-green-800 mt-1">{{ number_format($auditStats['logs_hari_ini'] ?? 0) }}</p>
                </div>
                <div class="p-4 rounded-xl {{ ($auditStats['login_gagal_24j'] ?? 0) > 0 ? 'bg-red-50 border-red-200' : 'bg-slate-50 border-slate-200' }} border">
                    <p class="text-[11px] font-bold {{ ($auditStats['login_gagal_24j'] ?? 0) > 0 ? 'text-red-700' : 'text-slate-500' }} uppercase">Login Gagal (24J)</p>
                    <p class="text-2xl font-black {{ ($auditStats['login_gagal_24j'] ?? 0) > 0 ? 'text-red-700' : 'text-slate-800' }} mt-1">{{ number_format($auditStats['login_gagal_24j'] ?? 0) }}</p>
                </div>
                <div class="p-4 rounded-xl bg-green-50 border border-green-200">
                    <p class="text-[11px] font-bold text-green-700 uppercase">Total Batch Bibit</p>
                    <p class="text-2xl font-black text-green-800 mt-1">{{ number_format($auditStats['total_bibit'] ?? 0) }}</p>
                </div>
                <div class="p-4 rounded-xl bg-blue-50 border border-blue-200">
                    <p class="text-[11px] font-bold text-blue-700 uppercase">Okulasi Berhasil</p>
                    <p class="text-2xl font-black text-blue-800 mt-1">{{ number_format($auditStats['okulasi_berhasil'] ?? 0) }}</p>
                </div>
                <div class="p-4 rounded-xl {{ ($auditStats['unread_notif'] ?? 0) > 0 ? 'bg-amber-50 border-amber-200' : 'bg-slate-50 border-slate-200' }} border">
                    <p class="text-[11px] font-bold {{ ($auditStats['unread_notif'] ?? 0) > 0 ? 'text-amber-700' : 'text-slate-500' }} uppercase">Notifikasi Baru</p>
                    <p class="text-2xl font-black {{ ($auditStats['unread_notif'] ?? 0) > 0 ? 'text-amber-800' : 'text-slate-800' }} mt-1">{{ number_format($auditStats['unread_notif'] ?? 0) }}</p>
                </div>
            </div>
        </div>
        @endif

        {{-- 2. STATS OVERVIEW (Clean: tanpa ikon dekoratif) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
                <div class="flex justify-between items-center mb-3">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pengguna Terdaftar</span>
                    <span class="px-2 py-0.5 bg-slate-100 rounded-lg text-[11px] font-bold text-slate-600">Total</span>
                </div>
                <h3 class="text-3xl font-black text-slate-800">{{ $stats['total_users'] }}</h3>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
                <div class="flex justify-between items-center mb-3">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Mitra Pekebun</span>
                    <span class="px-2 py-0.5 bg-green-50 text-green-700 rounded-lg text-[11px] font-bold">Produsen</span>
                </div>
                <h3 class="text-3xl font-black text-slate-800">{{ $stats['total_petani'] }}</h3>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
                <div class="flex justify-between items-center mb-3">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Konsumen Aktif</span>
                    <span class="px-2 py-0.5 bg-green-50 text-green-700 rounded-lg text-[11px] font-bold">Pembeli</span>
                </div>
                <h3 class="text-3xl font-black text-slate-800">{{ $stats['total_konsumen'] }}</h3>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
                <div class="flex justify-between items-center mb-3">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Artikel Edukasi</span>
                    <span class="px-2 py-0.5 bg-green-50 text-green-700 rounded-lg text-[11px] font-bold">Literasi</span>
                </div>
                <h3 class="text-3xl font-black text-slate-800">{{ $stats['total_konten_edukasi'] }}</h3>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm">
                <h3 class="text-sm text-slate-500 font-medium uppercase tracking-wider">Keuntungan AgriSmart</h3>
                <p class="text-3xl text-slate-900 font-black mt-1">
                    Rp {{ number_format($stats['pendapatan_bersih'], 0, ',', '.') }}
                </p>
                <p class="text-xs mt-2 text-slate-400">Total dari 06% komisi transaksi sukses</p>
            </div>

            <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm">
                <h3 class="text-sm text-slate-500 font-medium uppercase tracking-wider">Volume Transaksi Marketplace</h3>
                <p class="text-3xl text-slate-900 font-black mt-1">
                    Rp {{ number_format($stats['volume_transaksi'], 0, ',', '.') }}
                </p>
                <p class="text-xs mt-2 text-slate-400">Total perputaran transaksi berhasil di AgriSmart</p>
            </div>
        </div>

    </div>
</x-admin-layout>

