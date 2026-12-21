<x-portal-layout portalName="Manajemen Kebun" pageTitle="Audit Log Hash Chain" :menuItems="$menuItems">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">Audit Log Hash Chain (SHA-256)</h2>
            <p class="text-xs text-slate-500 mt-1">Catatan aktivitas operasional modul Manajemen Kebun pada tabel terpisah <code>audit_logs</code> yang saling terhubung melalui Hash Chain</p>
        </div>
        <form action="{{ route('portal.manajemen.aktivitas.verifikasi') }}" method="POST" class="self-start sm:self-auto">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                Verifikasi Hash Chain
            </button>
        </form>
    </div>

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

    @php
        $cv = session('hash_chain_verified', $chainVerification);
        $cvValid = $cv['is_valid'] ?? false;
    @endphp
    <div class="mb-6 rounded-2xl border p-5 shadow-sm {{ $cvValid ? 'bg-emerald-50/70 border-emerald-200' : 'bg-red-50 border-red-300' }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider {{ $cvValid ? 'text-emerald-900' : 'text-red-900' }}">
                        Status Integritas Rantai Hash (SHA-256):
                    </h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $cvValid ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white' }}">
                        {{ $cvValid ? 'Valid' : 'Hash Chain Broken' }}
                    </span>
                </div>
                <p class="text-xs mt-1 {{ $cvValid ? 'text-emerald-800' : 'text-red-800' }}">
                    Total diperiksa: <strong>{{ $cv['total_checked'] ?? 0 }}</strong> log &bull;
                    Valid: <strong>{{ $cv['valid_count'] ?? 0 }}</strong> &bull;
                    Terputus/Dimanipulasi: <strong>{{ $cv['broken_count'] ?? 0 }}</strong>
                    @if(!$cvValid && !empty($cv['first_broken_id']))
                        &bull; Titik putus pertama: <strong>Log #{{ $cv['first_broken_id'] }}</strong>
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('portal.manajemen.aktivitas') }}" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Modul</label>
                <select name="modul" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                    <option value="">Semua Modul MNJ</option>
                    @foreach($mnjModulOptions as $k => $lbl)
                        <option value="{{ $k }}" {{ request('modul') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Jenis Aktivitas</label>
                <select name="aktivitas" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 outline-none focus:border-green-500">
                    <option value="">Semua Aktivitas</option>
                    @foreach(['INSERT', 'UPDATE', 'DELETE', 'AKSES'] as $j)
                        <option value="{{ $j }}" {{ request('aktivitas') === $j ? 'selected' : '' }}>{{ $j }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl transition">Filter</button>
                <a href="{{ route('portal.manajemen.aktivitas') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition">Reset</a>
            </div>
        </div>
    </form>

    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left min-w-[900px]">
                <thead class="bg-slate-50 border-b border-slate-100 text-slate-600 uppercase font-bold">
                    <tr>
                        <th class="px-4 py-3.5">ID Log</th>
                        <th class="px-4 py-3.5">Waktu</th>
                        <th class="px-4 py-3.5">Modul</th>
                        <th class="px-4 py-3.5">Aktivitas</th>
                        <th class="px-4 py-3.5">Keterangan</th>
                        <th class="px-4 py-3.5">Previous Hash</th>
                        <th class="px-4 py-3.5">Current Hash</th>
                        <th class="px-4 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $rowStatus = $cv['row_statuses'][$log->id] ?? null;
                        @endphp
                        <tr class="hover:bg-slate-50/70 {{ ($rowStatus['status'] ?? '') === 'broken' ? 'bg-red-50/60' : '' }}">
                            <td class="px-4 py-3 font-mono font-bold text-slate-500">#{{ $log->id }}</td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ optional($log->waktu)->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800 whitespace-nowrap">{{ $log->modul_label }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $log->aktivitas === 'DELETE' ? 'bg-red-100 text-red-700' : ($log->aktivitas === 'UPDATE' ? 'bg-blue-100 text-blue-700' : ($log->aktivitas === 'AKSES' ? 'bg-slate-100 text-slate-700' : 'bg-emerald-100 text-emerald-700')) }}">
                                    {{ $log->aktivitas }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 max-w-xs">{{ $log->keterangan }}</td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500 whitespace-nowrap" title="{{ $log->previous_hash }}">{{ $log->short_previous_hash }}</td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-700 font-semibold whitespace-nowrap" title="{{ $log->current_hash }}">{{ $log->short_current_hash }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if(($rowStatus['status'] ?? '') === 'valid')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Valid</span>
                                @elseif(($rowStatus['status'] ?? '') === 'broken')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-red-600 text-white" title="{{ $rowStatus['reason'] ?? '' }}">Hash Chain Broken</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-slate-400">Belum ada catatan aktivitas pada modul Manajemen Kebun.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</x-portal-layout>
