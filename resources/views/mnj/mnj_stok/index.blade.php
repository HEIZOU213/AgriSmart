<x-portal-layout portalName="Manajemen Kebun" pageTitle="Persediaan Kebun" :menuItems="$menuItems">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <div>
        <h2 class="text-xl font-extrabold text-slate-800">Persediaan Kebun</h2>
        <p class="text-xs text-slate-500 mt-1">Kelola stok pupuk, pestisida, dan perlengkapan kebun berdasarkan blok lahan</p>
    </div>
    <a href="{{ route('portal.manajemen.stok.create') }}" class="px-4 py-2.5 bg-emerald-600 text-white text-sm font-bold rounded-xl hover:bg-emerald-700 shadow-sm transition self-start sm:self-auto">+ Tambah Persediaan</a>
</div>

@if(session('success'))
    <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-sm font-medium flex items-center justify-between">
        <span>{{ session('success') }}</span>
        <button data-dismiss-parent class="text-emerald-600 hover:text-emerald-800 text-xs font-bold px-2 py-1">✕</button>
    </div>
@endif

@if(isset($lahanList) && $lahanList->isNotEmpty())
<form method="GET" action="{{ route('portal.manajemen.stok.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
    <div class="w-64">
        <select name="lahan_id" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none focus:border-emerald-500">
            <option value="">Semua Lahan</option>
            @foreach($lahanList as $l)
                <option value="{{ $l->id }}" {{ request('lahan_id') == $l->id ? 'selected' : '' }}>{{ $l->nama_lahan }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition">Filter Lahan</button>
    @if(request('lahan_id'))
        <a href="{{ route('portal.manajemen.stok.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition">Reset</a>
    @endif
</form>
@endif

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left min-w-[780px]">
            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                    <th class="px-5 py-3.5 font-semibold text-slate-600 whitespace-nowrap">Nama Barang</th>
                    <th class="px-5 py-3.5 font-semibold text-slate-600 whitespace-nowrap">Lahan</th>
                    <th class="px-5 py-3.5 font-semibold text-slate-600 whitespace-nowrap">Kategori</th>
                    <th class="px-5 py-3.5 font-semibold text-slate-600 whitespace-nowrap">Stok Barang</th>
                    <th class="px-5 py-3.5 font-semibold text-slate-600 whitespace-nowrap">Satuan</th>
                    <th class="px-5 py-3.5 font-semibold text-slate-600 whitespace-nowrap">Harga/Unit</th>
                    <th class="px-5 py-3.5 font-semibold text-slate-600 whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
            @forelse($stok as $s)
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-5 py-3.5 font-semibold text-slate-800 whitespace-nowrap">{{ $s->nama_barang }}</td>
                    <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap text-xs font-medium">{{ $s->lahan->nama_lahan ?? 'Umum (Semua Lahan)' }}</td>
                    <td class="px-5 py-3.5 text-slate-500 whitespace-nowrap">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">{{ $s->kategori }}</span>
                    </td>
                    <td class="px-5 py-3.5 font-bold whitespace-nowrap {{ $s->jumlah <= 5 ? 'text-red-600' : 'text-slate-800' }}">{{ $s->jumlah }}</td>
                    <td class="px-5 py-3.5 text-slate-500 whitespace-nowrap">{{ $s->satuan }}</td>
                    <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $s->harga_satuan ? 'Rp '.number_format($s->harga_satuan,0,',','.') : '-' }}</td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <div class="flex gap-2">
                            <a href="{{ route('portal.manajemen.stok.edit',$s) }}" class="text-xs px-2.5 py-1 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 font-semibold transition">Edit</a>
                            <form action="{{ route('portal.manajemen.stok.destroy',$s) }}" method="POST" data-confirm="Hapus persediaan ini?">
                                @csrf @method('DELETE')
                                <button class="text-xs px-2.5 py-1 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 font-semibold transition">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data persediaan kebun.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $stok->links() }}</div>
</x-portal-layout>
