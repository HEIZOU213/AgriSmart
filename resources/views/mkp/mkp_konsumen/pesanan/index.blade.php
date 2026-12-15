<x-konsumen-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-gray-800 leading-tight">
            {{ __('Riwayat Pesanan') }}
        </h2>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6 pb-12">

        {{-- Flash Message Modern --}}
        @if (session('success'))
            <div x-data="{ show: true }" x-show="show" class="relative p-4 mb-4 text-sm text-green-800 rounded-xl bg-green-50 border border-green-200 shadow-sm flex items-start gap-3" role="alert">
                <svg class="w-5 h-5 text-green-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div class="flex-1">
                    <span class="font-medium">Berhasil!</span> {{ session('success') }}
                </div>
                <button @click="show = false" class="text-green-600 hover:text-green-800 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        @endif

        {{-- Daftar Pesanan --}}
        <div class="grid gap-6">
            @forelse ($pesanan as $item)
                {{-- Logic Status Badge --}}
                @php
                    $statusStyles = [
                        'pending'            => ['bg' => 'bg-yellow-50', 'text' => 'text-yellow-700', 'ring' => 'ring-yellow-600/20', 'icon' => '🕒'],
                        'booked'             => ['bg' => 'bg-indigo-50', 'text' => 'text-indigo-700', 'ring' => 'ring-indigo-600/20', 'icon' => '🌿'],
                        'menunggu_panen'     => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'ring' => 'ring-amber-600/20', 'icon' => '🌳'],
                        'menunggu_pelunasan' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'ring' => 'ring-orange-600/20', 'icon' => '⚖️'],
                        'paid'               => ['bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'ring' => 'ring-blue-600/20', 'icon' => '💳'],
                        'shipping'           => ['bg' => 'bg-purple-50', 'text' => 'text-purple-700', 'ring' => 'ring-purple-600/20', 'icon' => '🚚'],
                        'done'               => ['bg' => 'bg-green-50', 'text' => 'text-green-700', 'ring' => 'ring-green-600/20', 'icon' => '✅'],
                        'selesai'            => ['bg' => 'bg-green-50', 'text' => 'text-green-700', 'ring' => 'ring-green-600/20', 'icon' => '✅'],
                        'cancelled'          => ['bg' => 'bg-red-50', 'text' => 'text-red-700', 'ring' => 'ring-red-600/20', 'icon' => '❌'],
                    ];
                    $style = $statusStyles[$item->status] ?? ['bg' => 'bg-gray-50', 'text' => 'text-gray-700', 'ring' => 'ring-gray-600/20', 'icon' => '📦'];
                @endphp

                <div class="group bg-white rounded-2xl p-0 shadow-sm border border-gray-100 hover:shadow-lg hover:border-green-200 transition-all duration-300 relative overflow-hidden">
                    
                    {{-- Dekorasi Background Hover --}}
                    <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-green-50 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-500 blur-xl"></div>

                    <div class="p-6 relative z-10">
                        {{-- Baris Atas: ID & Tanggal vs Status --}}
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-full bg-green-50 flex items-center justify-center text-green-600">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        @if($item->isBookingDurian())
                                            <span class="text-xs font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded text-center">BOOKING DURIAN</span>
                                        @else
                                            <span class="text-xs font-bold text-green-600 bg-green-100 px-2 py-0.5 rounded text-center">ORDER</span>
                                        @endif
                                        <h3 class="font-bold text-lg text-gray-900 font-mono tracking-tight">#{{ $item->kode_pesanan }}</h3>
                                    </div>
                                    <p class="text-sm text-gray-500 mt-0.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        {{ $item->created_at->format('d F Y, H:i') }} WIB
                                    </p>
                                </div>
                            </div>

                            {{-- Badge Status Modern --}}
                            <div class="self-start md:self-center">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wide ring-1 ring-inset {{ $style['bg'] }} {{ $style['text'] }} {{ $style['ring'] }}">
                                    <span>{{ $style['icon'] }}</span> {{ str_replace('_', ' ', $item->status) }}
                                </span>
                            </div>
                        </div>

                        <hr class="border-dashed border-gray-200 mb-6">

                        {{-- Baris Bawah: Total & Action --}}
                        <div class="flex flex-col sm:flex-row justify-between items-end sm:items-center gap-6">
                            
                            {{-- Total Harga --}}
                            <div>
                                <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider mb-1">Total Tagihan</p>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-sm text-gray-500 font-medium">Rp</span>
                                    <span class="text-2xl md:text-3xl font-black text-gray-900 tracking-tight">{{ number_format($item->total_harga, 0, ',', '.') }}</span>
                                </div>
                                @if($item->isBookingDurian())
                                    <p class="text-xs font-semibold text-emerald-700 mt-1">
                                        @if($item->status === 'menunggu_pelunasan')
                                            Sisa Pelunasan: <strong class="text-amber-700">Rp {{ number_format($item->sisa_pelunasan, 0, ',', '.') }}</strong>
                                        @elseif($item->isLunas())
                                            Lunas (Panen Selesai)
                                        @else
                                            DP Terbayar: Rp {{ number_format($item->dp_amount ?: 100000, 0, ',', '.') }}
                                        @endif
                                    </p>
                                @endif
                            </div>

                            {{-- Actions Buttons --}}
                            <div class="flex items-center gap-3 w-full sm:w-auto">

                                {{-- [BARU] TOMBOL BAYAR (Hanya muncul jika Pending & Token Ada) --}}
                                @if ($item->status == 'pending' && $item->snap_token)
                                    @php
                                        $itemPekebun = $item->getPekebun();
                                        $itemIsProd = $itemPekebun?->isMidtransProduction() ?? false;
                                        $itemClientKey = $itemPekebun?->getMidtransClientKey() ?? config('services.midtrans.client_key');
                                    @endphp
                                    <button type="button"
                                        data-snap-order="{{ $item->id }}"
                                        data-snap-token="{{ $item->snap_token }}"
                                        data-snap-prod="{{ $itemIsProd ? '1' : '0' }}"
                                        data-snap-client="{{ $itemClientKey }}"
                                        class="btn-snap-pay flex-1 sm:flex-none text-center px-4 py-2.5 bg-yellow-500 hover:bg-yellow-600 text-white text-sm font-bold rounded-xl transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 focus:ring-2 focus:ring-offset-2 focus:ring-yellow-400 flex items-center justify-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                        </svg>
                                        Bayar
                                    </button>
                                @endif

                                {{-- Tombol Bayar Pelunasan (Jika menunggu_pelunasan) --}}
                                @if ($item->status == 'menunggu_pelunasan' && ($item->sisa_pelunasan ?? 0) > 0)
                                    <a href="{{ route('konsumen.pesanan.kwitansi', $item->id) }}"
                                       class="flex-1 sm:flex-none text-center px-4 py-2.5 bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold rounded-xl transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 flex items-center justify-center gap-1.5 focus:ring-2 focus:ring-offset-2 focus:ring-amber-400">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                        Bayar Pelunasan
                                    </a>
                                @endif

                                @if ($item->status == 'pending')
                                    {{-- Form Cancel Manual --}}
                                    <form action="{{ route('pesanan.cancel', $item->id) }}" method="POST" 
                                          data-confirm="Yakin ingin membatalkan pesanan? Stok akan dikembalikan.">
                                        @csrf
                                        <button type="submit" class="px-3 py-2 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 text-xs font-bold transition">
                                            Batalkan Pesanan
                                        </button>
                                    </form>
                                @endif

                                @if ($item->status == 'shipping')
                                    {{-- Konfirmasi Pesanan Diterima --}}
                                    <form action="{{ route('konsumen.pesanan.selesai', $item->id) }}" method="POST"
                                          data-confirm="Apakah pesanan sudah Anda terima dengan baik? Konfirmasi ini akan menyelesaikan pesanan.">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition shadow-sm hover:shadow">
                                            Pesanan Diterima
                                        </button>
                                    </form>
                                @endif
                                
                                {{-- Tombol E-Kwitansi --}}
                                @if ($item->status != 'cancelled')
                                    <a href="{{ route('konsumen.pesanan.kwitansi', $item->id) }}" 
                                       class="flex-1 sm:flex-none text-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 flex items-center justify-center gap-1.5 focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        E-Kwitansi
                                    </a>
                                @endif

                                {{-- Tombol Detail --}}
                                <a href="{{ route('konsumen.pesanan.show', $item->id) }}" 
                                    class="flex-1 sm:flex-none text-center px-6 py-2.5 bg-green-600 hover:bg-green-700 text-white text-sm font-bold rounded-xl transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                                    Lihat Detail
                                </a>
                                
                                {{-- Tombol Arsip --}}
                                <form action="{{ route('konsumen.pesanan.destroy', $item->id) }}" method="POST" data-confirm="Apakah Anda yakin ingin mengarsipkan/menghapus riwayat pesanan ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="p-2.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition-colors border border-gray-200 hover:border-red-200 group" 
                                            title="Hapuskan Pesanan">
                                        <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                {{-- Empty State --}}
                <div class="text-center py-20 bg-white rounded-3xl border border-dashed border-gray-300 shadow-sm">
                    <div class="w-20 h-20 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Belum ada riwayat pesanan</h3>
                    <p class="text-gray-500 mb-8 max-w-sm mx-auto">Sepertinya Anda belum melakukan transaksi apapun. Yuk, mulai belanja durian segar dari kebun langsung!</p>
                    <a href="{{ route('produk.index') }}" class="inline-flex items-center px-8 py-3 bg-green-600 text-white font-bold rounded-full hover:bg-green-700 transition shadow-lg hover:shadow-green-600/30 transform hover:-translate-y-1">
                        Mulai Belanja Sekarang
                    </a>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        <div class="mt-8 flex justify-center">
            {{ $pesanan->links() }}
        </div>

    </div>

    {{-- Dynamic Midtrans Snap Script & Handler --}}
    <script nonce="{{ $cspNonce ?? '' }}">
        document.addEventListener('click', function (e) {
            const payBtn = e.target.closest('.btn-snap-pay');
            if (payBtn) {
                openSnapPayment(
                    payBtn.dataset.snapOrder,
                    payBtn.dataset.snapToken,
                    payBtn.dataset.snapProd === '1',
                    payBtn.dataset.snapClient
                );
            }
        });

        function openSnapPayment(orderId, token, isProduction, clientKey) {
            if (!token || token.indexOf('FALLBACK-SNAP') !== -1 || token.indexOf('MOCK-SNAP') !== -1) {
                // Tampilkan loading / auto-refresh token dari server
                var refreshUrl = '/konsumen/pesanan/' + orderId + '/refresh-snap-token';
                fetch(refreshUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                })
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data.success && data.snap_token && data.snap_token.indexOf('FALLBACK') === -1) {
                        openSnapPayment(orderId, data.snap_token, data.is_production, data.client_key);
                    } else {
                        alert(data.message || 'Akun Midtrans penjual belum aktif atau kunci ditolak. Silakan hubungi penjual untuk memeriksa konfigurasi Midtrans mereka.');
                    }
                })
                .catch(function(err) {
                    alert('Gagal memperbarui token pembayaran. Silakan coba beberapa saat lagi.');
                });
                return;
            }

            var snapUrl = isProduction 
                ? 'https://app.midtrans.com/snap/snap.js' 
                : 'https://app.sandbox.midtrans.com/snap/snap.js';

            function doPay() {
                if (window.snap) {
                    window.snap.pay(token, {
                        onSuccess: function(result){ window.location.href = '/payment-finish?order_id=' + (result.order_id || ''); },
                        onPending: function(result){ location.reload(); },
                        onError: function(result){ alert('Pembayaran gagal: ' + (result.status_message || 'Terjadi kesalahan')); location.reload(); }
                    });
                }
            }

            var currentScript = document.getElementById('snap-dynamic-script');
            if (currentScript && currentScript.getAttribute('src') === snapUrl && window.snap) {
                doPay();
            } else {
                if (currentScript) currentScript.remove();
                var s = document.createElement('script');
                s.id = 'snap-dynamic-script';
                s.src = snapUrl;
                if (clientKey) {
                    s.setAttribute('data-client-key', clientKey);
                }
                s.onload = doPay;
                document.body.appendChild(s);
            }
        }
    </script>
</x-konsumen-layout>

