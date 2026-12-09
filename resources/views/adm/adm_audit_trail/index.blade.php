<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-xl text-slate-900">Monitoring Aktivitas Pengguna (Audit Trail)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Jejak digital login, logout, pengaksesan modul, dan perubahan data pembibitan secara real-time</p>
            </div>
            <a href="{{ route('admin.audit-trail.export', request()->query()) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Unduh Laporan CSV
            </a>
        </div>
    </x-slot>

    {{-- Kartu Statistik Ringkas --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Log Aktivitas</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($stats['total']) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold text-green-600 uppercase tracking-wider">Aktivitas Hari Ini</p>
            <p class="text-2xl font-extrabold text-green-700 mt-1">{{ number_format($stats['hari_ini']) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold text-blue-600 uppercase tracking-wider">Mutasi Data (CUD)</p>
            <p class="text-2xl font-extrabold text-blue-700 mt-1">{{ number_format($stats['mutasi']) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Autentikasi & Akses</p>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($stats['auth']) }}</p>
        </div>
        <div class="bg-white rounded-2xl border {{ ($stats['mencurigakan'] ?? 0) > 0 ? 'border-red-200 bg-red-50/40' : 'border-slate-200' }} shadow-sm p-4 col-span-2 lg:col-span-1">
            <p class="text-[11px] font-bold {{ ($stats['mencurigakan'] ?? 0) > 0 ? 'text-red-600' : 'text-slate-400' }} uppercase tracking-wider">Login Gagal (24 Jam)</p>
            <p class="text-2xl font-extrabold {{ ($stats['mencurigakan'] ?? 0) > 0 ? 'text-red-700' : 'text-slate-700' }} mt-1">{{ number_format($stats['mencurigakan'] ?? 0) }}</p>
        </div>
    </div>

    {{-- Panel Deteksi Aktivitas Mencurigakan (Segmentasi Log) --}}
    @if(!empty($suspiciousAlerts))
        <div class="mb-6 bg-red-50/90 border border-red-200 rounded-2xl p-4 space-y-2.5 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-extrabold text-red-800 uppercase tracking-wider flex items-center gap-2">
                    <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Deteksi Aktivitas Berpotensi Mencurigakan (24 Jam Terakhir)
                </h3>
                <span class="px-2.5 py-0.5 rounded-full bg-red-600 text-white text-[10px] font-bold">{{ count($suspiciousAlerts) }} Temuan</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                @foreach($suspiciousAlerts as $alert)
                    <div class="bg-white border border-red-200 rounded-xl p-3 flex items-center justify-between gap-3">
                        <div class="text-xs">
                            <p class="font-bold text-red-800">{{ $alert['title'] }}</p>
                            <p class="text-slate-600 mt-0.5">{{ $alert['detail'] }}</p>
                        </div>
                        <a href="{{ route('admin.audit-trail.index', $alert['filter']) }}" class="px-3 py-1.5 bg-red-100 hover:bg-red-600 hover:text-white text-red-700 text-[11px] font-bold rounded-lg whitespace-nowrap transition">
                            Telusuri
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Filter & Segmentasi Log --}}
    <form method="GET" action="{{ route('admin.audit-trail.index') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Pengguna</label>
                <select name="user_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
                    <option value="">Semua Pengguna</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ $u->role }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Jenis Aktivitas</label>
                <select name="jenis_aktivitas" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
                    <option value="">Semua Aktivitas</option>
                    @foreach($jenisList as $j)
                        <option value="{{ $j }}" {{ request('jenis_aktivitas') === $j ? 'selected' : '' }}>{{ $j }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Modul</label>
                <select name="modul" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
                    <option value="">Semua Modul</option>
                    @foreach($modulList as $k => $label)
                        <option value="{{ $k }}" {{ request('modul') === $k ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Dari Tanggal</label>
                <input type="date" name="dari_tanggal" value="{{ request('dari_tanggal') }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Sampai Tanggal</label>
                <input type="date" name="sampai_tanggal" value="{{ request('sampai_tanggal') }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Cari Kode / Keterangan</label>
                <div class="flex gap-1.5">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="BIB-001 / nama..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
                    <button type="submit" class="px-3.5 py-2 bg-green-600 text-white text-xs font-bold rounded-xl hover:bg-green-700">Filter</button>
                </div>
            </div>
        </div>
        @if(request()->hasAny(['user_id', 'jenis_aktivitas', 'modul', 'dari_tanggal', 'sampai_tanggal', 'search']))
            <div class="mt-3 pt-2 border-t border-slate-100 flex justify-end">
                <a href="{{ route('admin.audit-trail.index') }}" class="text-xs font-bold text-slate-500 hover:text-green-700">Reset Filter</a>
            </div>
        @endif
    </form>

    {{-- Tabel Log Audit Trail --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left min-w-[920px]">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-4 py-3.5 font-bold uppercase">Waktu</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Pengguna</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Modul</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Aktivitas</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Target / Kode Bibit</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Keterangan</th>
                        <th class="px-4 py-3.5 font-bold uppercase">IP</th>
                        <th class="px-4 py-3.5 font-bold uppercase text-center">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $badge = match($log->jenis_aktivitas) {
                                'LOGIN'          => 'bg-emerald-100 text-emerald-700',
                                'LOGIN_GAGAL'    => 'bg-rose-100 text-rose-800 ring-1 ring-rose-300',
                                'RESET_PASSWORD' => 'bg-amber-100 text-amber-800',
                                'LOGOUT'         => 'bg-slate-200 text-slate-700',
                                'AKSES'          => 'bg-sky-100 text-sky-700',
                                'INSERT'         => 'bg-green-100 text-green-700',
                                'UPDATE'         => 'bg-blue-100 text-blue-700',
                                'DELETE'         => 'bg-red-100 text-red-700',
                                default          => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600 font-medium">
                                {{ $log->waktu_aktivitas?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($log->user)
                                    <span class="font-bold text-slate-800 block">{{ $log->user->name }}</span>
                                    <span class="text-[11px] text-slate-400">{{ $log->user->username ?? $log->user->email }} &bull; {{ $log->user->role }}</span>
                                @else
                                    <span class="text-slate-400 italic">Sistem</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-semibold text-slate-700">{{ $log->modul_label }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full font-bold text-[10px] {{ $badge }}">{{ $log->jenis_aktivitas }}</span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($log->kode_bibit)
                                    <span class="font-mono font-bold text-emerald-700">{{ $log->kode_bibit }}</span>
                                @endif
                                @if($log->id_record)
                                    <span class="text-slate-400">#{{ $log->id_record }}</span>
                                @endif
                                @if(!$log->kode_bibit && !$log->id_record)
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600 max-w-xs truncate">{{ $log->keterangan ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <a href="{{ route('admin.audit-trail.show', $log) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-green-600 hover:text-white text-slate-700 rounded-lg font-bold transition">
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-slate-400">Belum ada aktivitas tercatat pada Audit Trail.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</x-admin-layout>
