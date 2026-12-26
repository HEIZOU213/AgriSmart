@php
    $context = request()->query('context', $context ?? 'konsumen');
    $isPetaniContext = $context === 'petani';
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aplikasi Mobile AgriSmart — Marketplace Durian Bengkalis</title>
    <x-favicon />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased flex flex-col min-h-screen">
    <x-preloader />
    <x-navbar />

    <main class="flex-1 pt-24 pb-20 lg:pt-28">
        {{-- HERO SECTION --}}
        <section class="relative overflow-hidden bg-gradient-to-b from-green-50 via-white to-slate-50 py-10 lg:py-16 border-b border-green-100/80">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

                @if(session('info'))
                    <div class="mb-6 p-4 rounded-2xl bg-green-50 border border-green-200 text-green-800 text-sm font-medium flex items-center gap-3">
                        <svg class="w-5 h-5 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                    {{-- Left Content --}}
                    <div class="lg:col-span-7">
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-green-100 text-green-800 text-xs font-bold uppercase tracking-wider border border-green-200 mb-5">
                            <span class="w-2 h-2 rounded-full bg-green-600 animate-pulse"></span>
                            Platform Mobile Resmi &bull; Android
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 leading-tight tracking-tight">
                            @if($isPetaniContext)
                                Kelola Penjualan &amp; Pesanan Durian Melalui <span class="text-green-600">Aplikasi Mobile AgriSmart</span>
                            @else
                                Marketplace Durian Bengkalis Kini Lebih Praktis di <span class="text-green-600">Aplikasi Mobile</span>
                            @endif
                        </h1>

                        <p class="mt-5 text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl">
                            @if($isPetaniContext)
                                Seluruh manajemen toko petani—kelola produk, update stok, konfirmasi pembayaran konsumen, hingga scan QR E-Kuitansi—kini dipusatkan di Aplikasi Android AgriSmart. Website tetap hadir untuk Portal Pembibitan, Pertumbuhan, Manajemen Kebun, IoT, dan Edukasi.
                            @else
                                Untuk memberikan pengalaman transaksi yang lebih cepat dan aman, katalog produk durian, keranjang belanja, upload bukti transfer, hingga E-Kuitansi QR Code kini tersedia secara penuh di Aplikasi Android AgriSmart.
                            @endif
                        </p>

                        {{-- CTA Buttons --}}
                        <div class="mt-8 flex flex-wrap items-center gap-3.5">
                            <button type="button"
                                    data-open-mobile-modal
                                    class="inline-flex items-center gap-2.5 px-7 py-4 rounded-2xl bg-green-600 hover:bg-green-700 text-white font-bold text-sm sm:text-base shadow-xl shadow-green-600/25 hover:-translate-y-0.5 transition-all">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                                Download Aplikasi (.APK)
                            </button>

                            @if($isPetaniContext && Auth::check() && in_array(Auth::user()->role, ['pekebun', 'petani']))
                                <a href="{{ route('portal.index') }}"
                                   class="inline-flex items-center gap-2 px-6 py-4 rounded-2xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm sm:text-base border border-slate-200 shadow-sm transition-all">
                                    Kembali ke Portal Kebun
                                </a>
                            @else
                                <a href="{{ route('homepage') }}"
                                   class="inline-flex items-center gap-2 px-6 py-4 rounded-2xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm sm:text-base border border-slate-200 shadow-sm transition-all">
                                    Kembali ke Beranda
                                </a>
                            @endif
                        </div>

                        <div class="mt-6 flex flex-wrap items-center gap-5 text-xs sm:text-sm text-slate-500 font-medium">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Verifikasi OTP Email
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                E-Kuitansi QR Terenkripsi
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Khusus Pulau Bengkalis
                            </span>
                        </div>
                    </div>

                    {{-- Right Phone Mockup Preview --}}
                    <div class="lg:col-span-5 flex justify-center">
                        <div class="w-full max-w-[320px] bg-slate-900 rounded-[2.5rem] p-3 shadow-2xl border-4 border-slate-800">
                            <div class="bg-slate-50 rounded-[2rem] overflow-hidden">
                                {{-- Mockup Header --}}
                                <div class="bg-gradient-to-r from-green-700 to-emerald-600 px-5 py-5 text-white">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <div class="text-[10px] uppercase tracking-widest text-emerald-200 font-bold">AgriSmart Mobile</div>
                                            <div class="text-base font-extrabold mt-0.5">Sentra Durian Bengkalis</div>
                                        </div>
                                        <div class="w-9 h-9 rounded-full bg-white p-1.5 flex items-center justify-center">
                                            <img src="{{ asset('images/nav-logo.png') }}" alt="AgriSmart" class="w-full h-full object-contain">
                                        </div>
                                    </div>
                                </div>

                                {{-- Mockup Body --}}
                                <div class="p-4 space-y-3">
                                    <div class="bg-white rounded-2xl p-3.5 border border-slate-100 shadow-sm">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-green-100 text-green-700">Ready Stock</span>
                                            <span class="text-xs font-bold text-amber-500">&#9733; 4.9</span>
                                        </div>
                                        <div class="font-bold text-sm text-slate-900">Durian Segar Pulau Bengkalis</div>
                                        <div class="text-xs text-slate-500 mt-0.5">Pesan langsung dari kebun petani lokal</div>
                                        <div class="mt-2.5 flex items-center justify-between">
                                            <span class="text-sm font-extrabold text-green-700">Harga Transparan</span>
                                            <span class="px-2.5 py-1 rounded-lg bg-green-600 text-white text-[11px] font-bold">Checkout</span>
                                        </div>
                                    </div>

                                    <div class="bg-white rounded-2xl p-3.5 border border-slate-100 shadow-sm flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <div class="font-bold text-xs text-slate-900">E-Kuitansi QR Code</div>
                                            <div class="text-[11px] text-slate-500">Verifikasi pickup &amp; simpan bukti PNG</div>
                                        </div>
                                    </div>

                                    <button type="button"
                                            data-open-mobile-modal
                                            class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-colors">
                                        Klik untuk Unduh Aplikasi
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ROLE FEATURES SECTION --}}
        <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 mt-14">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Semua Kebutuhan Marketplace dalam Satu Aplikasi</h2>
                <p class="mt-2 text-sm sm:text-base text-slate-600">Dirancang terpadu untuk memudahkan pembeli maupun mitra pekebun durian di Pulau Bengkalis.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Konsumen --}}
                <div class="bg-white rounded-3xl p-7 border {{ !$isPetaniContext ? 'border-green-300 ring-2 ring-green-100' : 'border-slate-200' }} shadow-sm">
                    <div class="flex items-center gap-3.5 mb-5">
                        <div class="w-12 h-12 rounded-2xl bg-green-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-extrabold text-slate-900">Fitur untuk Konsumen</h3>
                            <p class="text-xs text-slate-500 font-medium">Belanja durian segar &amp; booking panen</p>
                        </div>
                    </div>
                    <ul class="space-y-3 text-sm text-slate-600">
                        <li class="flex items-start gap-2.5"><span class="text-green-600 font-bold">&#10003;</span><span>Jelajah produk durian segar &amp; booking panen dengan filter dan rating penjual</span></li>
                        <li class="flex items-start gap-2.5"><span class="text-green-600 font-bold">&#10003;</span><span>Keranjang belanja terkelompok per penjual &amp; ongkir kecamatan Bengkalis / Bantan</span></li>
                        <li class="flex items-start gap-2.5"><span class="text-green-600 font-bold">&#10003;</span><span>Unggah bukti transfer langsung ke Rekening Bank atau DANA petani</span></li>
                        <li class="flex items-start gap-2.5"><span class="text-green-600 font-bold">&#10003;</span><span>E-Kuitansi QR Code terproteksi &amp; ekspor gambar PNG ke galeri HP</span></li>
                    </ul>
                </div>

                {{-- Petani --}}
                <div class="bg-white rounded-3xl p-7 border {{ $isPetaniContext ? 'border-green-300 ring-2 ring-green-100' : 'border-slate-200' }} shadow-sm">
                    <div class="flex items-center gap-3.5 mb-5">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-700 text-white flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-extrabold text-slate-900">Fitur untuk Mitra Petani</h3>
                            <p class="text-xs text-slate-500 font-medium">Kelola penjualan langsung dari kebun</p>
                        </div>
                    </div>
                    <ul class="space-y-3 text-sm text-slate-600">
                        <li class="flex items-start gap-2.5"><span class="text-green-600 font-bold">&#10003;</span><span>Tambah &amp; kelola produk durian ready stock maupun booking panen</span></li>
                        <li class="flex items-start gap-2.5"><span class="text-green-600 font-bold">&#10003;</span><span>Atur Rekening Bank dan nomor DANA untuk menerima pembayaran langsung</span></li>
                        <li class="flex items-start gap-2.5"><span class="text-green-600 font-bold">&#10003;</span><span>Periksa bukti transfer pembeli &amp; konfirmasi status pengiriman</span></li>
                        <li class="flex items-start gap-2.5"><span class="text-green-600 font-bold">&#10003;</span><span>Scan QR Code pickup pembeli secara real-time dengan validasi anti-replay</span></li>
                    </ul>
                </div>
            </div>
        </section>

        {{-- 3-STEP INSTALL GUIDE --}}
        <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 mt-14">
            <div class="bg-white rounded-3xl border border-slate-200 p-7 sm:p-10 shadow-sm">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Cara Pasang Aplikasi Android (.APK)</h2>
                        <p class="text-sm text-slate-500 mt-1">Ikuti 3 langkah mudah berikut untuk mulai menggunakan AgriSmart Mobile.</p>
                    </div>
                    <button type="button"
                            data-open-mobile-modal
                            class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-green-600 hover:bg-green-700 text-white text-sm font-bold shadow-md transition-all shrink-0">
                        Buka Pop-up Unduhan
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 p-5">
                        <div class="w-9 h-9 rounded-xl bg-green-600 text-white font-extrabold text-sm flex items-center justify-center mb-3">1</div>
                        <h3 class="font-bold text-slate-900 text-base mb-1">Unduh File APK</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Tekan tombol Download Aplikasi untuk menyimpan berkas installer <code class="text-green-700 font-semibold">.apk</code> ke perangkat Android Anda.</p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 p-5">
                        <div class="w-9 h-9 rounded-xl bg-green-600 text-white font-extrabold text-sm flex items-center justify-center mb-3">2</div>
                        <h3 class="font-bold text-slate-900 text-base mb-1">Izinkan Instalasi</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Ketuk file APK lalu aktifkan izin pemasangan aplikasi dari browser jika Android meminta konfirmasi keamanan.</p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 p-5">
                        <div class="w-9 h-9 rounded-xl bg-green-600 text-white font-extrabold text-sm flex items-center justify-center mb-3">3</div>
                        <h3 class="font-bold text-slate-900 text-base mb-1">Masuk / Daftar OTP</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Login menggunakan akun AgriSmart Anda, atau buat akun konsumen baru dengan verifikasi kode OTP email.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Auto-open Pop-up Download Aplikasi saat masuk halaman info mobile --}}
    <x-mobile-download-modal :auto-open="true" :context="$context" />

    <x-footer />
@include('partials.asisten-widget')
</body>
</html>
