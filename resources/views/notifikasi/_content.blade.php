<div class="max-w-4xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Pusat Notifikasi</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $user->role === 'admin'
                    ? 'Peringatan keamanan sistem, aktivitas mencurigakan, dan informasi pengguna'
                    : 'Pengingat jadwal perawatan bibit, kondisi kritis, hasil okulasi, dan bibit siap tanam' }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifikasi.read-all') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                        Tandai Semua Dibaca ({{ $unreadCount }})
                    </button>
                </form>
            @endif
            @if($user->role === 'pekebun')
                <a href="{{ route('portal.pembibitan.dashboard') }}" class="px-4 py-2 bg-white border border-slate-200 hover:border-green-400 text-slate-700 text-xs font-bold rounded-xl shadow-sm transition">
                    Portal Pembibitan
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs font-medium">{{ session('success') }}</div>
    @endif

    <div class="flex items-center gap-2 mb-4">
        <a href="{{ route('notifikasi.index') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-bold {{ !request('filter') ? 'bg-green-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Semua
        </a>
        <a href="{{ route('notifikasi.index', ['filter' => 'unread']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-bold {{ request('filter') === 'unread' ? 'bg-green-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Belum Dibaca ({{ $unreadCount }})
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm divide-y divide-slate-100 overflow-hidden">
        @forelse($notifikasi as $item)
            @php
                $badgeStyle = match($item->type) {
                    'danger'  => 'bg-red-100 text-red-700',
                    'warning' => 'bg-amber-100 text-amber-800',
                    'success' => 'bg-emerald-100 text-emerald-700',
                    default   => 'bg-sky-100 text-sky-700',
                };
                $dotColor = match($item->type) {
                    'danger'  => 'bg-red-500',
                    'warning' => 'bg-amber-500',
                    'success' => 'bg-emerald-500',
                    default   => 'bg-sky-500',
                };
            @endphp
            <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ !$item->is_read ? 'bg-green-50/40' : '' }}">
                <div class="flex items-start gap-3">
                    <span class="mt-1.5 w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $dotColor }}"></span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-900">{{ $item->judul }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badgeStyle }}">{{ $item->type }}</span>
                            @if(!$item->is_read)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-green-600 text-white">Baru</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $item->pesan }}</p>
                        <p class="text-[11px] text-slate-400 mt-1.5">{{ $item->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB ({{ $item->created_at?->diffForHumans() }})</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <form method="POST" action="{{ route('notifikasi.read', $item) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $item->url ? 'bg-green-600 hover:bg-green-700 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }} transition">
                            {{ $item->url ? 'Buka & Tandai Dibaca' : ($item->is_read ? 'Dibaca' : 'Tandai Dibaca') }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="p-12 text-center text-slate-400 text-sm">
                Belum ada notifikasi saat ini.
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifikasi->links() }}</div>
</div>
