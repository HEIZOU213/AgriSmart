<x-portal-layout portalName="Pembibitan" pageTitle="Kondisi Pertumbuhan Bibit" :menuItems="$menuItems">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <div>
        <h2 class="text-lg font-bold text-slate-800">Kondisi Pertumbuhan Bibit</h2>
        <p class="text-sm text-slate-500">Pantau dan catat tinggi, jumlah daun, serta kondisi kesehatan bibit terbaru (histori otomatis tersimpan di Riwayat & Audit Trail).</p>
    </div>
    @if(($availableBibitCount ?? 0) > 0)
        <a href="{{ route('portal.pembibitan.monitoring.create') }}" class="px-4 py-2 bg-emerald-600 text-white text-sm font-bold rounded-xl hover:bg-emerald-700 shadow-sm transition whitespace-nowrap">+ Catat Perkembangan</a>
    @else
        <a href="{{ route('portal.pembibitan.bibit.create') }}" class="px-4 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200 transition whitespace-nowrap">+ Tambah Bibit Terlebih Dahulu</a>
    @endif
</div>

@if(session('success'))
    <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-sm font-medium">
        {{ session('success') }}
    </div>
@endif

{{-- Filter & Search Bar --}}
<form method="GET" action="{{ route('portal.pembibitan.monitoring.index') }}" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-5 space-y-3">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
            <a href="{{ route('portal.pembibitan.monitoring.index', request()->except('kondisi', 'page')) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-colors {{ empty($currentKondisi) ? 'bg-green-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua
            </a>
            <a href="{{ route('portal.pembibitan.monitoring.index', array_merge(request()->except('page'), ['kondisi' => 'sehat'])) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-colors {{ $currentKondisi === 'sehat' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Sehat
            </a>
            <a href="{{ route('portal.pembibitan.monitoring.index', array_merge(request()->except('page'), ['kondisi' => 'kurang_sehat'])) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-colors {{ $currentKondisi === 'kurang_sehat' ? 'bg-yellow-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Kurang Sehat
            </a>
            <a href="{{ route('portal.pembibitan.monitoring.index', array_merge(request()->except('page'), ['kondisi' => 'kritis'])) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-colors {{ $currentKondisi === 'kritis' ? 'bg-red-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Kritis
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 w-full lg:w-auto">
            @if($currentKondisi)<input type="hidden" name="kondisi" value="{{ $currentKondisi }}">@endif
            <input type="date" name="dari_tanggal" value="{{ $dariTanggal ?? '' }}" title="Dari Tanggal"
                   class="px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-green-500 outline-none">
            <input type="date" name="sampai_tanggal" value="{{ $sampaiTanggal ?? '' }}" title="Sampai Tanggal"
                   class="px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-green-500 outline-none">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari kode / varietas..."
                   class="px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-green-500 outline-none">
            <div class="flex gap-1.5">
                <button type="submit" class="flex-1 px-3.5 py-2 bg-green-600 text-white text-xs font-bold rounded-xl hover:bg-green-700 transition">Filter</button>
                @if($currentKondisi || $dariTanggal || $sampaiTanggal || $search)
                    <a href="{{ route('portal.pembibitan.monitoring.index') }}" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200 transition">Reset</a>
                @endif
            </div>
        </div>
    </div>
</form>

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left min-w-[780px]">
            <thead class="bg-slate-50 border-b">
                <tr>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Bibit</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Tinggi Terakhir (cm)</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Jumlah Daun</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Kondisi</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Tanggal Update</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Catatan</th>
                    <th class="px-5 py-3 text-slate-600 font-semibold whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
            @forelse($monitoring as $m)
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-5 py-3 font-semibold text-slate-800 whitespace-nowrap">
                        <span class="font-mono text-xs text-slate-500">{{ $m->bibit->kode_bibit ?? '' }}</span>
                        <span class="block text-sm">{{ $m->bibit->nama_varietas ?? '-' }}</span>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap font-semibold text-slate-700">{{ $m->tinggi_cm !== null ? $m->tinggi_cm . ' cm' : '-' }}</td>
                    <td class="px-5 py-3 whitespace-nowrap font-semibold text-slate-700">{{ $m->jumlah_daun !== null ? $m->jumlah_daun . ' helai' : '-' }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs font-bold rounded-full {{ $m->kondisi=='sehat' ? 'bg-emerald-100 text-emerald-700' : ($m->kondisi=='kritis' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700') }}">
                            {{ ucfirst(str_replace('_',' ',$m->kondisi)) }}
                        </span>
                    </td>
                    <td class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $m->tanggal ? $m->tanggal->format('d M Y') : '-' }}</td>
                    <td class="px-5 py-3 text-slate-400 max-w-xs truncate">{{ $m->catatan ?? '-' }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            @if($m->bibit)
                            <a href="{{ route('portal.pembibitan.riwayat.index', ['bibit_id' => $m->bibit_id]) }}" class="text-xs px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 font-semibold transition">Riwayat & Grafik</a>
                            @endif
                            <a href="{{ route('portal.pembibitan.monitoring.edit', $m) }}" class="text-xs px-2.5 py-1 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 font-semibold transition">Edit / Update</a>
                            <form action="{{ route('portal.pembibitan.monitoring.destroy', $m) }}" method="POST" class="inline" onsubmit="return confirm('Hapus data kondisi pertumbuhan ini? (Jejak penghapusan tetap tercatat di Audit Trail)')">
                                @csrf @method('DELETE')
                                <button class="text-xs px-2.5 py-1 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 font-semibold transition">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data kondisi pertumbuhan bibit yang sesuai filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $monitoring->links() }}</div>
</x-portal-layout>
