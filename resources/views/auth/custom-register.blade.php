<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=2.0">
    <title>Pengajuan Mitra Petani - AgriSmart</title>
    <x-favicon />

    {{-- FONT: Plus Jakarta Sans --}}
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    {{-- Tailwind CSS --}}
    <script src="https://cdn.tailwindcss.com"></script>

    {{-- AOS Animation --}}
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" integrity="sha384-/rJKQnzOkEo+daG0jMjU1IwwY9unxt1NBw3Ef2fmOJ3PW/TfAg2KXVoWwMZQZtw9" crossorigin="anonymous" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            /* Pastikan overflow-x hidden untuk menghindari horizontal scroll yg tidak perlu */
            overflow-x: hidden;
        }

        /* Animasi Blob */
        .animate-blob { animation: blob 7s infinite; }
        .animation-delay-2000 { animation-delay: 2s; }
        .animation-delay-4000 { animation-delay: 4s; }

        /* Scrollbar Custom */
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #f0fdf4; }
        ::-webkit-scrollbar-thumb { background: #16a34a; border-radius: 5px; border: 2px solid #f0fdf4; }
        ::-webkit-scrollbar-thumb:hover { background: #15803d; }

        @keyframes blob {
            0%   { transform: translate(0px, 0px) scale(1); }
            33%  { transform: translate(30px, -50px) scale(1.1); }
            66%  { transform: translate(-20px, 20px) scale(0.9); }
            100% { transform: translate(0px, 0px) scale(1); }
        }

        /* Password match indicator */
        .password-match { border-color: #10b981 !important; background-color: #f0fdf4 !important; }
        .toggle-password { transition: color 0.2s ease; }
        .toggle-password:hover { color: #059669; }

        @media (max-width: 640px) {
            .touch-target { min-height: 44px; min-width: 44px; }
            .register-container { padding-top: 1.5rem; padding-bottom: 1.5rem; }
        }
    </style>
</head>

{{--
PERUBAHAN 1:
- Hapus class 'flex flex-col lg:flex-row' dari body.
- Kita pindahkan struktur flex ke dalam wrapper div baru agar layout fixed bekerja benar.
--}}

<body class="bg-white h-screen overflow-hidden selection:bg-green-500 selection:text-white antialiased">
    <x-preloader />

    {{-- WRAPPER UTAMA --}}
    <div class="flex flex-col lg:flex-row w-full relative">

        {{-- BAGIAN KIRI: FORM REGISTER (Flow Normal, Scrollbar Browser) --}}
        <div
            class="w-full lg:w-1/2 flex flex-col justify-center px-4 sm:px-6 md:px-8 lg:px-12 xl:px-16 py-4 sm:py-6 md:py-8 lg:py-10 register-container relative z-10 bg-white h-screen overflow-y-auto">

            {{-- Dekorasi Blob Background --}}
            <div
                class="blob-container absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none opacity-25 sm:opacity-30">
                <div
                    class="absolute -top-8 -left-8 w-32 h-32 sm:w-40 sm:h-40 md:w-48 md:h-48 lg:w-64 lg:h-64 bg-green-100 rounded-full mix-blend-multiply filter blur-2xl sm:blur-3xl opacity-50 animate-blob">
                </div>
                <div
                    class="absolute -top-4 right-4 w-28 h-28 sm:w-36 sm:h-36 md:w-40 md:h-40 lg:w-56 lg:h-56 bg-emerald-100 rounded-full mix-blend-multiply filter blur-2xl sm:blur-3xl opacity-50 animate-blob animation-delay-2000">
                </div>
                <div
                    class="absolute bottom-8 left-1/4 w-32 h-32 sm:w-36 sm:h-36 md:w-44 md:h-44 lg:w-60 lg:h-60 bg-teal-100 rounded-full mix-blend-multiply filter blur-2xl sm:blur-3xl opacity-50 animate-blob animation-delay-4000">
                </div>
            </div>

            {{-- Konten Formulir --}}
            <div class="relative w-full max-w-md mx-auto form-content" data-aos="fade-right" data-aos-duration="1000">

                {{-- Logo (Bisa di-klik ke beranda) --}}
                <div class="text-center mb-2">
                    <a href="{{ route('homepage') }}" class="inline-block hover:scale-105 transition-transform duration-300">
                        <div class="relative z-10 w-32 mx-auto flex items-center justify-center drop-shadow-md">
                            <img src="{{ asset('images/nav-logo.png') }}" alt="AgriSmart" class="w-full h-auto object-contain">
                        </div>
                    </a>
                    <p class="text-xs sm:text-sm font-semibold text-green-700 tracking-widest uppercase mt-1">Pengajuan Mitra Petani</p>
                    <p class="text-xs text-slate-500 mt-1">Akun petani dibuat oleh Admin setelah verifikasi kebun di Pulau Bengkalis.</p>
                </div>

                @if (session('success'))
                    <div class="mb-4 p-3.5 bg-green-50 text-green-800 rounded-xl border border-green-200 text-xs sm:text-sm font-medium">
                        {{ session('success') }}
                    </div>
                @endif

                {{-- Error Message --}}
                @if ($errors->any())
                    <div
                        class="mb-3 sm:mb-4 p-3 bg-red-50 text-red-700 rounded-lg flex items-start gap-2 text-xs sm:text-sm border border-red-100">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <ul class="space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>
                                    @if ($error === 'validation.unique' || str_contains(strtolower($error), 'unique') || str_contains(strtolower($error), 'already been taken'))
                                        Alamat email ini sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.
                                    @else
                                        {{ $error }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- FORM PENGAJUAN MITRA PETANI --}}
                <form action="{{ route('kontak.store') }}" method="POST" class="space-y-3 sm:space-y-4" id="partnerRegisterForm">
                    @csrf
                    <input type="hidden" name="pesan" id="pesan" value="{{ old('pesan') }}">

                    {{-- Nama Calon Mitra --}}
                    <div class="space-y-1.5">
                        <label for="nama" class="block text-sm font-semibold text-slate-700">Nama Calon Mitra</label>
                        <div class="relative">
                            <input type="text" name="nama" id="nama" required
                                class="w-full pl-10 sm:pl-12 pr-3 py-2.5 rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:border-green-500 focus:ring-2 focus:ring-green-100 transition-all duration-300 outline-none text-slate-900 text-sm sm:text-base font-medium placeholder-slate-400 touch-target"
                                placeholder="Nama Lengkap Calon Mitra" autocomplete="name" value="{{ old('nama') }}">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-slate-400 absolute left-3 sm:left-4 top-1/2 -translate-y-1/2"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                    </div>

                    {{-- Email Aktif --}}
                    <div class="space-y-1.5">
                        <label for="email" class="block text-sm font-semibold text-slate-700">Email Aktif</label>
                        <div class="relative">
                            <input type="email" name="email" id="email" required
                                class="w-full pl-10 sm:pl-12 pr-3 py-2.5 rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:border-green-500 focus:ring-2 focus:ring-green-100 transition-all duration-300 outline-none text-slate-900 text-sm sm:text-base font-medium placeholder-slate-400 touch-target"
                                placeholder="petani@email.com" autocomplete="email" value="{{ old('email') }}">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-slate-400 absolute left-3 sm:left-4 top-1/2 -translate-y-1/2"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207">
                                </path>
                            </svg>
                        </div>
                    </div>

                    {{-- No. WhatsApp Aktif --}}
                    <div class="space-y-1.5">
                        <label for="no_hp" class="block text-sm font-semibold text-slate-700">No. WhatsApp Aktif</label>
                        <div class="relative">
                            <input type="tel" name="no_hp" id="no_hp" required
                                class="w-full pl-10 sm:pl-12 pr-3 py-2.5 rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:border-green-500 focus:ring-2 focus:ring-green-100 transition-all duration-300 outline-none text-slate-900 text-sm sm:text-base font-medium placeholder-slate-400 touch-target"
                                placeholder="081234567890" autocomplete="tel" value="{{ old('no_hp') }}">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-slate-400 absolute left-3 sm:left-4 top-1/2 -translate-y-1/2"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                        </div>
                    </div>

                    {{-- Kecamatan di Pulau Bengkalis --}}
                    <div class="space-y-1.5">
                        <label for="kecamatan" class="block text-sm font-semibold text-slate-700">Kecamatan di Pulau Bengkalis</label>
                        <select id="kecamatan" required
                            class="w-full px-3.5 py-2.5 rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:border-green-500 focus:ring-2 focus:ring-green-100 transition-all duration-300 outline-none text-slate-900 text-sm sm:text-base font-medium touch-target">
                            <option value="Kecamatan Bengkalis, Pulau Bengkalis">Bengkalis</option>
                            <option value="Kecamatan Bantan, Pulau Bengkalis">Bantan</option>
                        </select>
                    </div>

                    {{-- Alamat / Deskripsi Kebun --}}
                    <div class="space-y-1.5">
                        <label for="alamat_kebun" class="block text-sm font-semibold text-slate-700">Alamat / Deskripsi Kebun Durian</label>
                        <textarea id="alamat_kebun" rows="3" required
                            class="w-full px-3.5 py-2.5 rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:border-green-500 focus:ring-2 focus:ring-green-100 transition-all duration-300 outline-none text-slate-900 text-sm sm:text-base font-medium placeholder-slate-400 resize-none"
                            placeholder="Contoh: Jl. Kelapapati Darat, Desa Kelapapati, luas kebun 1 Ha (Durian Montong &amp; Lokal)."></textarea>
                    </div>

                    {{-- Tombol Kirim Pengajuan --}}
                    <div class="pt-1">
                        <button type="submit"
                            class="w-full py-3 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700 shadow-lg shadow-green-600/20 hover:shadow-green-600/30 active:scale-[0.98] transition-all duration-300 flex items-center justify-center gap-2 text-sm sm:text-base touch-target">
                            <span>Ajukan Pendaftaran Mitra</span>
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                            </svg>
                        </button>
                    </div>
                </form>

                {{-- Footer Link --}}
                <div class="mt-5 text-center pt-4 border-t border-slate-100 space-y-3">
                    <div>
                        <p class="text-slate-500 text-xs sm:text-sm font-medium">Akun Mitra Petani sudah dibuat Admin?</p>
                        <a href="{{ route('login') }}"
                            class="inline-block mt-1 text-green-600 font-bold hover:text-green-800 transition-colors hover:underline text-sm sm:text-base touch-target">
                            Masuk ke Akun
                        </a>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-400">
                        Ingin mendaftar sebagai Konsumen / Pembeli? Silakan daftar melalui
                        <a href="{{ route('mobile.app') }}" class="text-green-600 font-semibold hover:underline">Aplikasi Android AgriSmart</a>.
                    </p>
                </div>
            </div>
        </div>

        {{--
        BAGIAN KANAN: GAMBAR & DEKORASI
        - PERUBAHAN 2:
        - Menambahkan: 'fixed top-0 right-0 z-20'
        - Gambar tetap diam (fixed), sementara kiri scrolling.
        --}}
        <div
            class="hidden lg:flex fixed top-0 right-0 w-1/2 h-screen relative bg-white items-center justify-center overflow-hidden z-20">
            <div class="absolute inset-0 bg-gradient-to-tr from-green-50/50 to-white"></div>
            <div class="absolute inset-0 opacity-10">
                <img src="{{ asset('images/logo2.png') }}" alt="AgriSmart Pattern" class="w-full h-full object-cover">
            </div>
            <div class="relative z-10 max-w-md px-6 lg:px-10 xl:px-12 text-center" data-aos="fade-up"
                data-aos-delay="200">
                <h2 class="text-2xl lg:text-3xl xl:text-4xl font-bold text-slate-900 mb-4 leading-snug">
                    Bergabunglah dengan <span class="text-green-600">AgriSmart</span>
                </h2>
                <p class="text-slate-500 text-base lg:text-lg leading-relaxed font-medium opacity-95">
                    "Bergabunglah dengan komunitas pekebun durian cerdas Indonesia. Daftarkan kebun Anda sekarang!"
                </p>
            </div>
        </div>
    </div>

    {{-- Script AOS --}}
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" integrity="sha384-wziAfh6b/qT+3LrqebF9WeK4+J5sehS6FA10J1t3a866kJ/fvU5UwofWnQyzLtwu" crossorigin="anonymous"></script>
    <script nonce="{{ $cspNonce ?? '' }}">
        // Inisialisasi AOS sekali saja
        AOS.init({
            once: true,
            disable: 'mobile'
        });

        document.addEventListener('DOMContentLoaded', function () {
            const partnerForm = document.getElementById('partnerRegisterForm');
            const namaInput = document.getElementById('nama');
            const emailInput = document.getElementById('email');
            const noHpInput = document.getElementById('no_hp');
            const kecamatanSelect = document.getElementById('kecamatan');
            const alamatInput = document.getElementById('alamat_kebun');
            const pesanHidden = document.getElementById('pesan');

            function syncPartnerMessage() {
                if (!pesanHidden) return;
                const nama = (namaInput?.value || '').trim();
                const email = (emailInput?.value || '').trim();
                const noHp = (noHpInput?.value || '').trim();
                const kec = (kecamatanSelect?.value || '').trim();
                const alamat = (alamatInput?.value || '').trim();
                pesanHidden.value =
                    `PENDAFTARAN MITRA PETANI DURIAN BENGKALIS:\n` +
                    `Nama Pemohon: ${nama}\n` +
                    `No. WhatsApp: ${noHp}\n` +
                    `Email Akun Pemohon: ${email}\n` +
                    `Wilayah: ${kec}\n` +
                    `Alamat / Detail Kebun: ${alamat}\n\n` +
                    `TINDAKAN ADMIN WEB:\n` +
                    `Mohon Admin memvalidasi kebun ini dan membuatkan akun di menu Admin > Pengguna > Tambah Akun Mitra Petani (Role: Pekebun).`;
            }

            if (partnerForm) {
                [namaInput, emailInput, noHpInput, kecamatanSelect, alamatInput].forEach(el => {
                    if (el) {
                        el.addEventListener('input', syncPartnerMessage);
                        el.addEventListener('change', syncPartnerMessage);
                    }
                });
                partnerForm.addEventListener('submit', syncPartnerMessage);
            }

            // Mobile experience improvements
            const inputs = document.querySelectorAll('input, button, a');
            inputs.forEach(input => {
                input.addEventListener('touchstart', function () {
                    this.classList.add('active');
                });

                input.addEventListener('touchend', function () {
                    this.classList.remove('active');
                });
            });

            // Prevent zoom on iOS
            document.addEventListener('touchstart', function (event) {
                if (event.target.tagName === 'INPUT' || event.target.tagName === 'TEXTAREA') {
                    event.target.style.fontSize = '16px';
                }
            });
        });
    </script>
</body>

</html>

