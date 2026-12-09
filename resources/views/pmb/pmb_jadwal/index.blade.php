<x-portal-layout portalName="Pembibitan" pageTitle="Jadwal Perawatan" :menuItems="$menuItems">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <div>
        <h2 class="text-lg font-bold text-slate-800">Jadwal Perawatan Bibit</h2>
        <p class="text-sm text-slate-500">Penjadwalan penyiraman, pemupukan, dan perawatan rutin bibit durian</p>
    </div>
    <a href="{{ route('portal.pembibitan.jadwal.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 text-white text-sm font-bold rounded-xl hover:bg-emerald-700 shadow-sm transition">+ Buat Jadwal</a>
</div>
@if(session('success'))
    <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-sm font-medium">
        {{ session('success') }}
    </div>
@endif

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-5 flex flex-col md:flex-row items-center justify-between gap-3">
    <div class="flex items-center gap-1.5 overflow-x-auto w-full md:w-auto">
        <a href="{{ route('portal.pembibitan.jadwal.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ empty($currentStatus) ? 'bg-green-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Semua</a>
        <a href="{{ route('portal.pembibitan.jadwal.index', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ ($currentStatus ?? '') === 'pending' ? 'bg-yellow-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Pending</a>
        <a href="{{ route('portal.pembibitan.jadwal.index', ['status' => 'selesai']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ ($currentStatus ?? '') === 'selesai' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Selesai</a>
        <a href="{{ route('portal.pembibitan.jadwal.index', ['status' => 'batal']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ ($currentStatus ?? '') === 'batal' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Batal</a>
    </div>
    <form method="GET" action="{{ route('portal.pembibitan.jadwal.index') }}" class="w-full md:w-64">
        @if(!empty($currentStatus))<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
        <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari kode bibit / perawatan..." class="w-full px-4 py-2 text-xs rounded-xl border border-slate-200 focus:border-green-500 outline-none">
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left min-w-[780px]">
            <thead class="bg-slate-50 border-b">
                <tr>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Bibit</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Jenis Perawatan</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Tanggal</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Status</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Keterangan</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
            @forelse($jadwal as $j)
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-5 py-3 font-semibold text-slate-800 whitespace-nowrap">
                        <span class="font-mono text-xs text-slate-500">{{ $j->bibit->kode_bibit ?? '-' }}</span>
                        <span class="block text-sm">{{ $j->bibit->nama_varietas ?? '-' }}</span>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap font-medium text-slate-700">{{ $j->jenis_perawatan }}</td>
                    <td class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $j->tanggal_jadwal ? $j->tanggal_jadwal->format('d M Y') : '-' }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs font-bold rounded-full {{ $j->status=='selesai' ? 'bg-emerald-100 text-emerald-700' : ($j->status=='batal' ? 'bg-red-100 text-red-600' : 'bg-yellow-100 text-yellow-700') }}">
                            {{ ucfirst($j->status) }}
                        </span>
                    </td>
                    <td class="px-5 py-3 text-slate-500 max-w-xs truncate">{{ $j->catatan ?? '-' }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            @if($j->status=='pending')
                            <form action="{{ route('portal.pembibitan.jadwal.selesai',$j) }}" method="POST" class="inline">
                                @csrf @method('PATCH')
                                <button class="text-xs px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 font-semibold transition">Tandai Selesai</button>
                            </form>
                            @endif
                            <a href="{{ route('portal.pembibitan.jadwal.edit', $j) }}" class="text-xs px-2.5 py-1 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 font-semibold transition">Edit</a>
                            <form action="{{ route('portal.pembibitan.jadwal.destroy', $j) }}" method="POST" class="inline" onsubmit="return confirm('Hapus jadwal perawatan ini?')">
                                @csrf @method('DELETE')
                                <button class="text-xs px-2.5 py-1 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 font-semibold transition">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada jadwal perawatan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $jadwal->links() }}</div>
</x-portal-layout>
