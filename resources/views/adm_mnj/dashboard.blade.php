<x-admin-mnj-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-green-50 text-green-700 text-[11px] font-bold uppercase tracking-wider border border-green-100 mb-1.5">
                    Admin Manajemen Kebun (MNJ)
                </div>
                <h2 class="font-extrabold text-2xl text-slate-900">Dashboard Admin</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Pengawasan pengguna MNJ dan verifikasi integritas catatan aktivitas pada tabel <code>audit_logs</code> berbasis Hash Chain SHA-256.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin-mnj.laporan') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 hover:border-green-400 text-slate-700 text-xs font-bold rounded-xl shadow-sm transition">
                    Laporan Kebun
                </a>
                <a href="{{ route('admin-mnj.pengguna.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 hover:border-green-400 text-slate-700 text-xs font-bold rounded-xl shadow-sm transition">
                    Kelola Data Pengguna
                </a>
                <a href="{{ route('admin-mnj.audit-log.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    Buka Audit Log &rarr;
                </a>
            </div>
        </div>
    </x-slot>

    {{-- Status Integritas Hash Chain (audit_logs) --}}
    @php $cvValid = $chainVerification['is_valid'] ?? false; @endphp
    <div class="mb-6 rounded-2xl border p-4 shadow-sm {{ $cvValid ? 'bg-emerald-50/70 border-emerald-200' : 'bg-red-50 border-red-300' }}">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider {{ $cvValid ? 'text-emerald-900' : 'text-red-900' }}">
                        Status Integritas Audit Log Hash Chain (SHA-256):
                    </h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $cvValid ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white' }}">
                        {{ $cvValid ? 'Valid' : 'Hash Chain Broken' }}
                    </span>
                </div>
                <p class="text-xs mt-1 {{ $cvValid ? 'text-emerald-800' : 'text-red-800' }}">
                    Diperiksa: <strong>{{ $chainVerification['total_checked'] ?? 0 }}</strong> log &bull;
                    Valid: <strong>{{ $chainVerification['valid_count'] ?? 0 }}</strong> &bull;
                    Terputus/Dimanipulasi: <strong>{{ $chainVerification['broken_count'] ?? 0 }}</strong>
                    @if(!$cvValid && !empty($chainVerification['first_broken_id']))
                        &bull; Titik putus pertama: <strong>Log #{{ $chainVerification['first_broken_id'] }}</strong>
                    @endif
                </p>
            </div>
            <form action="{{ route('admin-mnj.audit-log.verify') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    Verifikasi Hash Chain
                </button>
            </form>
        </div>
    </div>

    {{-- Ringkasan Statistik Admin MNJ --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        <a href="{{ route('admin-mnj.pengguna.index') }}" class="bg-white rounded-2xl border border-slate-200 hover:border-green-300 shadow-sm p-5 transition">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pengguna MNJ Terdaftar</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['total_pengguna']) }}</p>
            <p class="text-[11px] text-slate-500 mt-1">{{ number_format($stats['total_pekebun']) }} Pemilik Kebun &bull; {{ number_format($stats['total_admin']) }} Admin MNJ</p>
        </a>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Lahan Kebun</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['total_lahan']) }}</p>
            <p class="text-[11px] text-slate-500 mt-1">Tercatat pada tabel <code>lahan</code></p>
        </div>
        <a href="{{ route('admin-mnj.audit-log.index') }}" class="bg-white rounded-2xl border border-slate-200 hover:border-green-300 shadow-sm p-5 transition">
            <p class="text-[11px] font-bold text-green-700 uppercase tracking-wider">Catatan Audit Log</p>
            <p class="text-2xl font-black text-green-700 mt-1">{{ number_format($stats['total_audit']) }}</p>
            <p class="text-[11px] text-slate-500 mt-1">{{ number_format($stats['audit_hari_ini']) }} hari ini &bull; {{ number_format($stats['audit_mutasi']) }} mutasi data</p>
        </a>
    </div>

    {{-- Aktivitas Audit Log Terbaru --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Riwayat Audit Log Terbaru</h3>
                <p class="text-xs text-slate-500">10 aktivitas terbaru pengguna MNJ pada tabel <code>audit_logs</code>.</p>
            </div>
            <a href="{{ route('admin-mnj.audit-log.index') }}" class="text-xs font-bold text-green-700 hover:underline">Lihat Semua &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-bold uppercase">ID</th>
                        <th class="px-4 py-3 font-bold uppercase">Waktu</th>
                        <th class="px-4 py-3 font-bold uppercase">Pengguna</th>
                        <th class="px-4 py-3 font-bold uppercase">Modul</th>
                        <th class="px-4 py-3 font-bold uppercase">Aktivitas</th>
                        <th class="px-4 py-3 font-bold uppercase">Current Hash</th>
                        <th class="px-4 py-3 font-bold uppercase">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentLogs as $log)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-slate-500">#{{ $log->id }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $log->waktu?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap font-bold text-slate-800">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $log->modul_label }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $log->aktivitas === 'DELETE' ? 'bg-red-100 text-red-700' : ($log->aktivitas === 'UPDATE' ? 'bg-blue-100 text-blue-800' : ($log->aktivitas === 'AKSES' ? 'bg-slate-100 text-slate-700' : 'bg-green-100 text-green-800')) }}">
                                    {{ $log->aktivitas }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-600">{{ $log->short_current_hash }}</td>
                            <td class="px-4 py-3 text-slate-600 max-w-xs truncate">{{ $log->keterangan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-400">Belum ada aktivitas pada tabel audit_logs.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-mnj-layout>
