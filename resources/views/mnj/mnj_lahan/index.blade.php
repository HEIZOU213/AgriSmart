<x-portal-layout portalName="Manajemen Kebun" pageTitle="Data Lahan" :menuItems="$menuItems">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <div>
        <h2 class="text-xl font-extrabold text-slate-800">Data Lahan</h2>
        <p class="text-xs text-slate-500 mt-1">Kelola blok lahan yang terhubung dengan persediaan, panen, jadwal, biaya, dan informasi cuaca</p>
    </div>
    <a href="{{ route('portal.manajemen.lahan.create') }}" class="px-4 py-2.5 bg-emerald-600 text-white text-sm font-bold rounded-xl hover:bg-emerald-700 shadow-sm transition self-start sm:self-auto">+ Tambah Lahan</a>
</div>

@if(session('success'))
    <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-sm font-medium flex items-center justify-between">
        <span>{{ session('success') }}</span>
        <button data-dismiss-parent class="text-emerald-600 hover:text-emerald-800 text-xs font-bold px-2 py-1">✕</button>
    </div>
@endif

<form method="GET" action="{{ route('portal.manajemen.lahan.index') }}" class="mb-5 flex flex-wrap items-center gap-2">
    <input type="text" name="search" value="{{ $search ?? request('search') }}" placeholder="Cari nama lahan atau lokasi..."
           class="w-full sm:w-72 px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none focus:border-emerald-500">
    <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition">Cari</button>
    @if(!empty($search) || request('search'))
        <a href="{{ route('portal.manajemen.lahan.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition">Reset</a>
    @endif
</form>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($lahan as $l)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <h3 class="font-bold text-slate-800">{{ $l->nama_lahan }}</h3>
                        @if($l->lokasi)
                            <p class="text-xs text-slate-400 mt-0.5">{{ $l->lokasi }}</p>
                        @endif
                    </div>
                    <span class="px-2.5 py-1 text-xs font-bold rounded-full {{ $l->kondisi=='baik' ? 'bg-emerald-100 text-emerald-700' : ($l->kondisi=='buruk' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700') }}">
                        {{ ucfirst($l->kondisi) }}
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-2 text-sm mb-3">
                    <div>
                        <p class="text-xs text-slate-400">Luas</p>
                        <p class="font-bold text-slate-700">{{ $l->luas_ha }} ha</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400">Jumlah Pohon</p>
                        <p class="font-bold text-slate-700">{{ $l->jumlah_pohon ?? 0 }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold text-slate-500 mb-4 pt-2 border-t border-slate-100">
                    <span class="px-2 py-0.5 rounded-lg bg-slate-50">Persediaan: {{ $l->stok_barang_count ?? 0 }}</span>
                    <span class="px-2 py-0.5 rounded-lg bg-slate-50">Panen: {{ $l->panen_count ?? 0 }}</span>
                    <span class="px-2 py-0.5 rounded-lg bg-slate-50">Jadwal: {{ $l->jadwal_count ?? 0 }}</span>
                    <span class="px-2 py-0.5 rounded-lg bg-slate-50">Biaya: {{ $l->biaya_operasional_count ?? 0 }}</span>
                    <span class="px-2 py-0.5 rounded-lg bg-slate-50">Cuaca: {{ $l->informasi_cuaca_count ?? 0 }}</span>
                </div>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('portal.manajemen.lahan.edit',$l) }}" class="flex-1 text-center text-xs py-1.5 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 font-semibold transition">Edit</a>
                <form action="{{ route('portal.manajemen.lahan.destroy',$l) }}" method="POST" data-confirm="Hapus lahan ini?" class="flex-1">
                    @csrf @method('DELETE')
                    <button class="w-full text-xs py-1.5 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 font-semibold transition">Hapus</button>
                </form>
            </div>
        </div>
    @empty
        <div class="col-span-3 text-center py-10 text-slate-400">
            Belum ada data lahan. <a href="{{ route('portal.manajemen.lahan.create') }}" class="text-emerald-600 font-semibold hover:underline">Tambah sekarang</a>
        </div>
    @endforelse
</div>
<div class="mt-4">{{ $lahan->links() }}</div>
</x-portal-layout>
