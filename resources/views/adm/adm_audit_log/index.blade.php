@php
    $layoutComponent = $layoutComponent ?? 'admin-layout';
    $routePrefix = $routePrefix ?? 'admin.audit-log';
@endphp
<x-dynamic-component :component="$layoutComponent">
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-xl text-slate-900">Audit Log Hash Chain (Modul MNJ)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pemantauan &amp; verifikasi integritas catatan aktivitas Manajemen Kebun pada tabel <code>audit_logs</code> (SHA-256)</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route($routePrefix . '.verify') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Verifikasi Hash Chain
                    </button>
                </form>
                <a href="{{ route($routePrefix . '.export', request()->query()) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Unduh CSV
                </a>
            </div>
        </div>
    </x-slot>

    @if(session('success'))
        <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-800 text-xs font-bold shadow-sm">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-800 text-xs font-bold shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- Panel Status Integritas Hash Chain --}}
    @php
        $cv = session('hash_chain_verified', $chainVerification);
        $cvValid = $cv['is_valid'] ?? false;
    @endphp
    <div class="mb-6 rounded-2xl border p-4 shadow-sm {{ $cvValid ? 'bg-emerald-50/70 border-emerald-200' : 'bg-red-50 border-red-300' }}">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 {{ $cvValid ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white' }}">
                    @if($cvValid)
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    @else
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    @endif
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider {{ $cvValid ? 'text-emerald-900' : 'text-red-900' }}">
                            Integritas Audit Log Hash Chain (SHA-256):
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $cvValid ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white' }}">
                            {{ $cvValid ? 'Valid' : 'Hash Chain Broken' }}
                        </span>
                    </div>
                    <p class="text-xs mt-1 {{ $cvValid ? 'text-emerald-800' : 'text-red-800' }}">
                        Diperiksa: <strong>{{ $cv['total_checked'] ?? 0 }}</strong> log &bull;
                        Valid: <strong>{{ $cv['valid_count'] ?? 0 }}</strong> &bull;
                        Terputus/Dimanipulasi: <strong>{{ $cv['broken_count'] ?? 0 }}</strong>
                        @if(!$cvValid && !empty($cv['first_broken_id']))
                            &bull; Titik putus pertama: <strong>Log #{{ $cv['first_broken_id'] }}</strong>
                        @endif
                    </p>
                </div>
            </div>
        </div>
        @if(!$cvValid && !empty($cv['broken_entries']))
            <div class="mt-3 pt-3 border-t border-red-200 space-y-1.5">
                @foreach(array_slice($cv['broken_entries'], 0, 5) as $be)
                    <div class="text-xs bg-white/80 border border-red-200 rounded-xl px-3 py-2 text-red-800">
                        <span class="font-extrabold">Log #{{ $be['id'] }} ({{ $be['aktivitas'] }}):</span>
                        <span>{{ $be['reason'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Statistik Ringkas --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Log MNJ</p>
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
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Akses Halaman</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ number_format($stats['akses']) }}</p>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route($routePrefix . '.index') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Pengguna</label>
                <select name="user_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
                    <option value="">Semua Pengguna</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Aktivitas</label>
                <select name="aktivitas" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
                    <option value="">Semua Aktivitas</option>
                    @foreach($aktivitasList as $a)
                        <option value="{{ $a }}" {{ request('aktivitas') === $a ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Modul MNJ</label>
                <select name="modul" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
                    <option value="">Semua Modul</option>
                    @foreach($modulList as $k => $lbl)
                        <option value="{{ $k }}" {{ request('modul') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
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
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Cari Keterangan / Hash</label>
                <div class="flex gap-1.5">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ket / hash..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 outline-none focus:border-green-500">
                    <button type="submit" class="px-3.5 py-2 bg-green-600 text-white text-xs font-bold rounded-xl hover:bg-green-700">Filter</button>
                </div>
            </div>
        </div>
    </form>

    {{-- Tabel --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left min-w-[960px]">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-4 py-3.5 font-bold uppercase">ID</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Waktu</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Pengguna</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Modul</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Aktivitas</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Previous Hash</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Current Hash</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Rantai</th>
                        <th class="px-4 py-3.5 font-bold uppercase">Keterangan</th>
                        <th class="px-4 py-3.5 font-bold uppercase text-center">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $rowChain = $chainVerification['row_statuses'][$log->id] ?? null;
                        @endphp
                        <tr class="hover:bg-slate-50 transition-colors {{ ($rowChain['status'] ?? '') === 'broken' ? 'bg-red-50/60' : '' }}">
                            <td class="px-4 py-3 font-mono font-bold text-slate-500">#{{ $log->id }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $log->waktu?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap font-bold text-slate-800">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap font-semibold text-slate-700">{{ $log->modul_label }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full font-bold text-[10px] {{ $log->aktivitas === 'DELETE' ? 'bg-red-100 text-red-700' : ($log->aktivitas === 'UPDATE' ? 'bg-blue-100 text-blue-800' : ($log->aktivitas === 'AKSES' ? 'bg-slate-100 text-slate-700' : 'bg-green-100 text-green-800')) }}">
                                    {{ $log->aktivitas }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-500" title="{{ $log->previous_hash }}">{{ $log->short_previous_hash }}</td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-700 font-semibold" title="{{ $log->current_hash }}">{{ $log->short_current_hash }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if(($rowChain['status'] ?? '') === 'valid')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Valid</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-600 text-white" title="{{ $rowChain['reason'] ?? '' }}">Hash Chain Broken</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600 max-w-xs truncate">{{ $log->keterangan ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <a href="{{ route($routePrefix . '.show', $log) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-green-600 hover:text-white text-slate-700 rounded-lg font-bold transition">
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-12 text-center text-slate-400">Belum ada aktivitas tercatat pada tabel audit_logs.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</x-dynamic-component>
