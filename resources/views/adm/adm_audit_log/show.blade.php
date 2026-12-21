@php
    $layoutComponent = $layoutComponent ?? 'admin-layout';
    $routePrefix = $routePrefix ?? 'admin.audit-log';
@endphp
<x-dynamic-component :component="$layoutComponent">
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route($routePrefix . '.index') }}" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-600 hover:text-green-700 text-xs font-bold shadow-sm">
                &larr; Kembali
            </a>
            <div>
                <h2 class="font-bold text-xl text-slate-900">Detail Audit Log Hash Chain #{{ $auditLog->id }}</h2>
                <p class="text-xs text-slate-500">{{ $auditLog->waktu?->timezone('Asia/Jakarta')->format('d F Y, H:i:s') }} WIB</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Informasi Aktivitas</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div>
                    <span class="text-xs text-slate-400 font-bold uppercase block">Pengguna</span>
                    <span class="font-bold text-slate-800">{{ $auditLog->user?->name ?? 'Sistem' }}</span>
                    @if($auditLog->user)
                        <span class="text-xs text-slate-500 block">{{ $auditLog->user->email }} ({{ $auditLog->user->role }})</span>
                    @endif
                </div>
                <div>
                    <span class="text-xs text-slate-400 font-bold uppercase block">Modul &amp; Aktivitas</span>
                    <span class="font-bold text-slate-800">{{ $auditLog->modul_label }}</span>
                    <span class="ml-1.5 px-2 py-0.5 bg-slate-100 text-slate-700 rounded-full text-xs font-bold">{{ $auditLog->aktivitas }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-400 font-bold uppercase block">IP Address &amp; ID Record</span>
                    <span class="font-mono text-slate-700">{{ $auditLog->ip_address ?? '-' }}</span>
                    @if($auditLog->id_record)
                        <span class="text-xs text-slate-500">(ID Record: #{{ $auditLog->id_record }})</span>
                    @endif
                </div>
                <div class="sm:col-span-3">
                    <span class="text-xs text-slate-400 font-bold uppercase block">Keterangan</span>
                    <span class="text-slate-700">{{ $auditLog->keterangan ?? '-' }}</span>
                </div>
            </div>
        </div>

        {{-- Integritas Hash Chain --}}
        <div class="bg-white rounded-2xl border {{ ($entryStatus['status'] ?? '') === 'broken' ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} shadow-sm p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Integritas Hash Chain (SHA-256)</h3>
                @if(($entryStatus['status'] ?? '') === 'valid')
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800">Valid</span>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-red-600 text-white">Hash Chain Broken</span>
                @endif
            </div>
            @if(($entryStatus['status'] ?? '') === 'broken' && !empty($entryStatus['reason']))
                <div class="mb-4 p-3 rounded-xl bg-red-100/80 border border-red-200 text-xs text-red-900 font-semibold">
                    {{ $entryStatus['reason'] }}
                </div>
            @endif
            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase block">Previous Hash</span>
                    <code class="block mt-1 p-2.5 rounded-xl bg-slate-50 border border-slate-200 font-mono text-slate-700 break-all">{{ $auditLog->previous_hash ?? '-' }}</code>
                </div>
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase block">Current Hash (Tersimpan)</span>
                    <code class="block mt-1 p-2.5 rounded-xl bg-slate-50 border border-slate-200 font-mono text-slate-800 break-all">{{ $auditLog->current_hash ?? '-' }}</code>
                </div>
                @if(!empty($entryStatus['recomputed_hash']))
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase block">Hasil Hitung Ulang SHA-256</span>
                    <code class="block mt-1 p-2.5 rounded-xl bg-slate-50 border border-slate-200 font-mono {{ ($entryStatus['recomputed_hash'] === $auditLog->current_hash) ? 'text-emerald-700' : 'text-red-700 font-bold' }} break-all">{{ $entryStatus['recomputed_hash'] }}</code>
                </div>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-red-100 shadow-sm p-6">
                <h3 class="text-sm font-bold text-red-700 uppercase tracking-wider mb-3">Data Lama (Before)</h3>
                @if(is_array($auditLog->data_lama) && !empty($auditLog->data_lama))
                    <div class="divide-y divide-slate-100 text-xs">
                        @foreach($auditLog->data_lama as $key => $val)
                            <div class="py-2 flex justify-between gap-4">
                                <span class="font-semibold text-slate-500">{{ $key }}</span>
                                <span class="font-mono text-slate-800 text-right break-all">{{ is_array($val) ? json_encode($val) : ($val ?? 'NULL') }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic py-6 text-center">NULL</p>
                @endif
            </div>
            <div class="bg-white rounded-2xl border border-green-200 shadow-sm p-6">
                <h3 class="text-sm font-bold text-green-700 uppercase tracking-wider mb-3">Data Baru (After)</h3>
                @if(is_array($auditLog->data_baru) && !empty($auditLog->data_baru))
                    <div class="divide-y divide-slate-100 text-xs">
                        @foreach($auditLog->data_baru as $key => $val)
                            <div class="py-2 flex justify-between gap-4">
                                <span class="font-semibold text-slate-500">{{ $key }}</span>
                                <span class="font-mono text-slate-800 text-right break-all">{{ is_array($val) ? json_encode($val) : ($val ?? 'NULL') }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic py-6 text-center">NULL</p>
                @endif
            </div>
        </div>
    </div>
</x-dynamic-component>
