<x-admin-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.audit-trail.index') }}" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-600 hover:text-green-700 text-xs font-bold shadow-sm">
                    &larr; Kembali
                </a>
                <div>
                    <h2 class="font-bold text-xl text-slate-900">Detail Log Audit Trail #{{ $auditTrail->id }}</h2>
                    <p class="text-xs text-slate-500">{{ $auditTrail->waktu_aktivitas?->timezone('Asia/Jakarta')->format('d F Y, H:i:s') }} WIB</p>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        {{-- Metadata Log --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Informasi Aktivitas</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div>
                    <span class="text-xs text-slate-400 font-bold uppercase block">Pengguna</span>
                    <span class="font-bold text-slate-800">{{ $auditTrail->user?->name ?? 'Sistem' }}</span>
                    @if($auditTrail->user)
                        <span class="text-xs text-slate-500 block">{{ $auditTrail->user->email }} ({{ $auditTrail->user->role }})</span>
                    @endif
                </div>
                <div>
                    <span class="text-xs text-slate-400 font-bold uppercase block">Modul & Jenis Aktivitas</span>
                    <span class="font-bold text-slate-800">{{ $auditTrail->modul_label }}</span>
                    <span class="ml-1.5 px-2 py-0.5 bg-slate-100 text-slate-700 rounded-full text-xs font-bold">{{ $auditTrail->jenis_aktivitas }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-400 font-bold uppercase block">Target Record / Kode Bibit</span>
                    <span class="font-mono font-bold text-emerald-700">{{ $auditTrail->kode_bibit ?? '-' }}</span>
                    @if($auditTrail->id_record)
                        <span class="text-xs text-slate-500">(ID Record: #{{ $auditTrail->id_record }})</span>
                    @endif
                </div>
                <div>
                    <span class="text-xs text-slate-400 font-bold uppercase block">IP Address</span>
                    <span class="font-mono text-slate-700">{{ $auditTrail->ip_address ?? '-' }}</span>
                </div>
                <div class="sm:col-span-2">
                    <span class="text-xs text-slate-400 font-bold uppercase block">Keterangan</span>
                    <span class="text-slate-700">{{ $auditTrail->keterangan ?? '-' }}</span>
                </div>
            </div>
        </div>

        {{-- Perbandingan Data Lama vs Data Baru (Before vs After) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-red-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-bold text-red-700 uppercase tracking-wider">Data Lama (Before)</h3>
                    <span class="text-[11px] text-slate-400">Kondisi sebelum aksi</span>
                </div>
                @if(is_array($auditTrail->data_lama) && !empty($auditTrail->data_lama))
                    <div class="divide-y divide-slate-100 text-xs">
                        @foreach($auditTrail->data_lama as $key => $val)
                            @php $isChanged = array_key_exists($key, $auditTrail->changed_fields); @endphp
                            <div class="py-2 flex justify-between gap-4 {{ $isChanged && $auditTrail->jenis_aktivitas === 'UPDATE' ? 'bg-red-50/60 px-2 rounded' : '' }}">
                                <span class="font-semibold text-slate-500">{{ $key }}</span>
                                <span class="font-mono text-slate-800 text-right break-all">{{ is_array($val) ? json_encode($val) : ($val ?? 'NULL') }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic py-6 text-center">NULL (Tidak ada data lama untuk aktivitas {{ $auditTrail->jenis_aktivitas }})</p>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-bold text-emerald-700 uppercase tracking-wider">Data Baru (After)</h3>
                    <span class="text-[11px] text-slate-400">Kondisi sesudah aksi</span>
                </div>
                @if(is_array($auditTrail->data_baru) && !empty($auditTrail->data_baru))
                    <div class="divide-y divide-slate-100 text-xs">
                        @foreach($auditTrail->data_baru as $key => $val)
                            @php $isChanged = array_key_exists($key, $auditTrail->changed_fields); @endphp
                            <div class="py-2 flex justify-between gap-4 {{ $isChanged && $auditTrail->jenis_aktivitas === 'UPDATE' ? 'bg-emerald-50/70 px-2 rounded' : '' }}">
                                <span class="font-semibold text-slate-500">{{ $key }}</span>
                                <span class="font-mono text-slate-800 text-right break-all">{{ is_array($val) ? json_encode($val) : ($val ?? 'NULL') }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic py-6 text-center">NULL (Tidak ada data baru untuk aktivitas {{ $auditTrail->jenis_aktivitas }})</p>
                @endif
            </div>
        </div>
    </div>
</x-admin-layout>
