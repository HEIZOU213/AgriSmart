<x-portal-layout portalName="Pembibitan" pageTitle="Katalog Daun Durian" :menuItems="$menuItems">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <div>
        <h2 class="text-lg font-bold text-slate-800">Katalog Daun Durian</h2>
        <p class="text-sm text-slate-500">Referensi karakteristik morfologi daun untuk membantu identifikasi varietas bibit durian</p>
    </div>
    <a href="{{ route('portal.pembibitan.katalog.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white text-sm font-bold rounded-xl hover:bg-green-700 transition-colors shadow-sm">
        + Tambah Referensi Daun
    </a>
</div>

@if(session('success'))
    <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-sm font-medium">{{ session('success') }}</div>
@endif

<form method="GET" action="{{ route('portal.pembibitan.katalog.index') }}" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-6 flex flex-col sm:flex-row gap-3">
    <div class="relative flex-1">
        <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari varietas, kode (D197/D200), bentuk daun, atau ciri khas..." class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-green-500 outline-none">
        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
    </div>
    <button type="submit" class="px-5 py-2.5 bg-green-600 text-white text-sm font-bold rounded-xl hover:bg-green-700 transition">Cari</button>
    @if($search)
        <a href="{{ route('portal.pembibitan.katalog.index') }}" class="px-4 py-2.5 bg-slate-100 text-slate-600 text-sm font-bold rounded-xl hover:bg-slate-200 transition text-center">Reset</a>
    @endif
</form>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
    @forelse($katalog as $item)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col">
            <div class="h-40 bg-gradient-to-br from-green-50 to-emerald-100 flex items-center justify-center relative overflow-hidden">
                @if($item->gambar_daun)
                    <img src="{{ asset('storage/' . $item->gambar_daun) }}" alt="{{ $item->nama_varietas }}" class="w-full h-full object-cover">
                @else
                    <div class="text-center px-4">
                        <svg class="w-12 h-12 text-emerald-600/70 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                        <span class="text-xs font-bold text-emerald-800/70 uppercase tracking-wider">{{ $item->kode_varietas ?: 'Referensi Morfologi' }}</span>
                    </div>
                @endif
                @if($item->kode_varietas)
                    <span class="absolute top-3 right-3 px-2.5 py-1 bg-white/90 backdrop-blur text-emerald-800 text-xs font-extrabold rounded-full shadow-sm">{{ $item->kode_varietas }}</span>
                @endif
            </div>

            <div class="p-5 flex-1 flex flex-col">
                <h3 class="text-base font-extrabold text-slate-800 mb-3">{{ $item->nama_varietas }}</h3>

                <dl class="space-y-1.5 text-xs flex-1">
                    <div class="flex justify-between gap-2 border-b border-slate-50 pb-1">
                        <dt class="text-slate-400 font-semibold">Bentuk</dt>
                        <dd class="text-slate-700 font-semibold text-right">{{ $item->bentuk_daun }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 border-b border-slate-50 pb-1">
                        <dt class="text-slate-400 font-semibold">Ujung</dt>
                        <dd class="text-slate-700 text-right">{{ $item->ujung_daun }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 border-b border-slate-50 pb-1">
                        <dt class="text-slate-400 font-semibold">Pangkal</dt>
                        <dd class="text-slate-700 text-right">{{ $item->pangkal_daun }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 border-b border-slate-50 pb-1">
                        <dt class="text-slate-400 font-semibold">Tepi</dt>
                        <dd class="text-slate-700 text-right">{{ $item->tepi_daun }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 border-b border-slate-50 pb-1">
                        <dt class="text-slate-400 font-semibold">Warna</dt>
                        <dd class="text-slate-700 text-right">{{ $item->warna_daun }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 border-b border-slate-50 pb-1">
                        <dt class="text-slate-400 font-semibold">Ukuran</dt>
                        <dd class="text-slate-700 text-right">{{ $item->ukuran_daun }}</dd>
                    </div>
                </dl>

                <div class="mt-3 p-3 bg-emerald-50/60 rounded-xl text-xs text-slate-600 leading-relaxed">
                    <strong class="text-emerald-900 block mb-0.5">Ciri Khas:</strong>
                    {{ $item->ciri_khas }}
                </div>

                @if($item->user_id === Auth::id() || $item->user_id === null)
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <a href="{{ route('portal.pembibitan.katalog.edit', $item) }}" class="text-xs px-3 py-1.5 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 font-semibold">Edit</a>
                    @if($item->user_id === Auth::id())
                    <form action="{{ route('portal.pembibitan.katalog.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus referensi katalog daun ini?')">
                        @csrf @method('DELETE')
                        <button class="text-xs px-3 py-1.5 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 font-semibold">Hapus</button>
                    </form>
                    @endif
                </div>
                @endif
            </div>
        </div>
    @empty
        <div class="col-span-full bg-white rounded-2xl border border-slate-100 p-10 text-center text-slate-400">
            Tidak ditemukan varietas pada katalog daun.
        </div>
    @endforelse
</div>
</x-portal-layout>
