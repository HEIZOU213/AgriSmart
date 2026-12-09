<x-portal-layout portalName="Pembibitan" pageTitle="Hasil Okulasi" :menuItems="$menuItems">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <div>
        <h2 class="text-lg font-bold text-slate-800">Hasil Okulasi Bibit</h2>
        <p class="text-sm text-slate-500">Pencatatan proses dan hasil sambung pucuk / okulasi bibit durian</p>
    </div>
    <a href="{{ route('portal.pembibitan.okulasi.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white text-sm font-bold rounded-xl hover:bg-green-700 transition-colors shadow-sm">
        + Catat Hasil Okulasi
    </a>
</div>

@if(session('success'))
    <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-sm font-medium">{{ session('success') }}</div>
@endif

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-5 flex flex-col md:flex-row items-center justify-between gap-3">
    <div class="flex items-center gap-1.5 overflow-x-auto w-full md:w-auto">
        <a href="{{ route('portal.pembibitan.okulasi.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ empty($currentStatus) ? 'bg-green-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Semua</a>
        <a href="{{ route('portal.pembibitan.okulasi.index', ['status_okulasi' => 'proses']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $currentStatus === 'proses' ? 'bg-yellow-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Proses</a>
        <a href="{{ route('portal.pembibitan.okulasi.index', ['status_okulasi' => 'berhasil']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $currentStatus === 'berhasil' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Berhasil</a>
        <a href="{{ route('portal.pembibitan.okulasi.index', ['status_okulasi' => 'gagal']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $currentStatus === 'gagal' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Gagal</a>
    </div>
    <form method="GET" action="{{ route('portal.pembibitan.okulasi.index') }}" class="w-full md:w-64">
        @if($currentStatus)<input type="hidden" name="status_okulasi" value="{{ $currentStatus }}">@endif
        <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari kode bibit / entres..." class="w-full px-4 py-2 text-xs rounded-xl border border-slate-200 focus:border-green-500 outline-none">
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left min-w-[780px]">
            <thead class="bg-slate-50 border-b text-slate-600">
                <tr>
                    <th class="px-5 py-3 font-semibold">Bibit</th>
                    <th class="px-5 py-3 font-semibold">Tanggal Okulasi</th>
                    <th class="px-5 py-3 font-semibold">Batang Bawah</th>
                    <th class="px-5 py-3 font-semibold">Batang Atas (Entres)</th>
                    <th class="px-5 py-3 font-semibold">Status Okulasi</th>
                    <th class="px-5 py-3 font-semibold">Keterangan</th>
                    <th class="px-5 py-3 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
            @forelse($okulasi as $o)
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-5 py-3 font-semibold text-slate-800 whitespace-nowrap">
                        <span class="font-mono text-xs text-slate-500">{{ $o->bibit->kode_bibit ?? '-' }}</span>
                        <span class="block text-sm">{{ $o->bibit->nama_varietas ?? '-' }}</span>
                    </td>
                    <td class="px-5 py-3 text-slate-600 whitespace-nowrap">{{ $o->tanggal_okulasi ? $o->tanggal_okulasi->format('d M Y') : '-' }}</td>
                    <td class="px-5 py-3 text-slate-700">{{ $o->batang_bawah }}</td>
                    <td class="px-5 py-3 text-slate-700 font-medium">{{ $o->batang_atas }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        @php $oc = ['berhasil'=>'bg-emerald-100 text-emerald-700','proses'=>'bg-yellow-100 text-yellow-700','gagal'=>'bg-red-100 text-red-700'][$o->status_okulasi] ?? 'bg-slate-100 text-slate-600'; @endphp
                        <span class="px-2.5 py-1 text-xs font-bold rounded-full {{ $oc }}">{{ ucfirst($o->status_okulasi) }}</span>
                    </td>
                    <td class="px-5 py-3 text-slate-500 max-w-xs truncate">{{ $o->keterangan ?? '-' }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            @if($o->bibit)
                            <a href="{{ route('portal.pembibitan.riwayat.index', ['bibit_id' => $o->bibit_id]) }}" class="text-xs px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 font-semibold">Riwayat</a>
                            @endif
                            <a href="{{ route('portal.pembibitan.okulasi.edit', $o) }}" class="text-xs px-2.5 py-1 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 font-semibold">Edit</a>
                            <form action="{{ route('portal.pembibitan.okulasi.destroy', $o) }}" method="POST" onsubmit="return confirm('Hapus data okulasi ini?')">
                                @csrf @method('DELETE')
                                <button class="text-xs px-2.5 py-1 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 font-semibold">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data hasil okulasi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $okulasi->links() }}</div>
</x-portal-layout>
