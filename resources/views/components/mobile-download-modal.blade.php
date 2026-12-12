@props(['autoOpen' => false, 'context' => 'konsumen'])

@php
    $isPetani = ($context === 'petani') || (Auth::check() && in_array(Auth::user()->role, ['pekebun', 'petani']));
    $configuredUrl = trim((string) env('MOBILE_APP_DOWNLOAD_URL', ''));
    $localApkRelative = 'downloads/agrismart-mobile.apk';
    $hasLocalApk = file_exists(public_path($localApkRelative));
    $downloadHref = $configuredUrl !== ''
        ? $configuredUrl
        : ($hasLocalApk ? asset($localApkRelative) : null);
@endphp

<div id="agriMobileDownloadModal"
     data-auto-open="{{ $autoOpen ? '1' : '0' }}"
     aria-hidden="true"
     role="dialog"
     aria-modal="true"
     aria-labelledby="agriModalTitle"
     class="fixed inset-0 z-[100] hidden items-center justify-center p-4 sm:p-6">

    {{-- Backdrop --}}
    <div id="agriModalBackdrop"
         class="fixed inset-0 bg-slate-900/65 backdrop-blur-sm transition-opacity duration-200 opacity-0"></div>

    {{-- Modal Panel --}}
    <div id="agriModalPanel"
         class="relative z-10 w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-green-100 overflow-hidden transform transition-all duration-200 scale-95 opacity-0">

        {{-- Top Gradient Header --}}
        <div class="bg-gradient-to-br from-green-700 via-green-600 to-emerald-600 px-6 py-6 text-white relative">
            <button type="button"
                    id="agriModalCloseBtn"
                    aria-label="Tutup Pop-up"
                    class="absolute top-4 right-4 w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <div class="flex items-center gap-4 pr-8">
                <div class="w-14 h-14 rounded-2xl bg-white p-2 shadow-lg shrink-0 flex items-center justify-center">
                    <img src="{{ asset('images/nav-logo.png') }}" alt="AgriSmart" class="w-full h-full object-contain">
                </div>
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/20 text-[10px] font-bold uppercase tracking-wider mb-1">
                        Android Application (.APK)
                    </span>
                    <h3 id="agriModalTitle" class="text-lg sm:text-xl font-extrabold leading-snug">
                        Download Aplikasi AgriSmart Mobile
                    </h3>
                </div>
            </div>
        </div>

        {{-- Body --}}
        <div class="p-6 space-y-5">
            <p class="text-sm text-slate-600 leading-relaxed">
                @if($isPetani)
                    Kelola katalog produk durian, terima pesanan konsumen Pulau Bengkalis, verifikasi bukti transfer, dan pindai QR E-Kuitansi langsung dari aplikasi Android AgriSmart.
                @else
                    Belanja durian segar &amp; booking panen Pulau Bengkalis, pantau pengiriman, dan simpan E-Kuitansi QR Code dengan lebih praktis di aplikasi Android AgriSmart.
                @endif
            </p>

            {{-- Highlight Checklist --}}
            <div class="bg-green-50/70 border border-green-100 rounded-2xl p-4 space-y-2.5">
                <div class="text-xs font-bold uppercase tracking-wider text-green-800">Langkah Instalasi di Android:</div>
                <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                    <span class="w-5 h-5 rounded-full bg-green-600 text-white font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">1</span>
                    <span>Tekan tombol <strong>Unduh Aplikasi (.APK)</strong> di bawah ini.</span>
                </div>
                <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                    <span class="w-5 h-5 rounded-full bg-green-600 text-white font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">2</span>
                    <span>Buka file hasil unduhan dan izinkan <em>Install from Unknown Sources</em> bila diminta.</span>
                </div>
                <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                    <span class="w-5 h-5 rounded-full bg-green-600 text-white font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">3</span>
                    <span>Masuk dengan akun AgriSmart Anda atau daftar konsumen baru dengan verifikasi OTP email.</span>
                </div>
            </div>

            @if(!$downloadHref)
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs leading-relaxed">
                    <strong>Info Server:</strong> File installer belum ditempatkan di <code class="font-semibold">public/downloads/agrismart-mobile.apk</code> (atau <code class="font-semibold">MOBILE_APP_DOWNLOAD_URL</code> belum diatur di <code class="font-semibold">.env</code>). Hubungi admin jika membutuhkan tautan unduhan langsung.
                </div>
            @endif

            {{-- Action Buttons --}}
            <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
                @if($downloadHref)
                    <a href="{{ $downloadHref }}"
                       @if($hasLocalApk && $configuredUrl === '') download="AgriSmart-Mobile.apk" @endif
                       class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-green-600 hover:bg-green-700 text-white font-bold text-sm shadow-lg shadow-green-600/25 transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        Unduh Aplikasi (.APK)
                    </a>
                @else
                    <a href="{{ route('kontak.show') }}"
                       class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-green-600 hover:bg-green-700 text-white font-bold text-sm shadow-lg shadow-green-600/25 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        Hubungi Admin untuk APK
                    </a>
                @endif

                <button type="button"
                        id="agriModalLaterBtn"
                        class="px-5 py-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm transition-colors">
                    Tutup
                </button>
            </div>

            @if(!$autoOpen)
                <div class="text-center pt-1">
                    <a href="{{ route('mobile.app', ['context' => $isPetani ? 'petani' : 'konsumen']) }}"
                       class="text-xs font-semibold text-green-700 hover:text-green-800 hover:underline">
                        Lihat Informasi Lengkap Aplikasi Mobile &rarr;
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    if (window.__agriMobileModalBound) return;
    window.__agriMobileModalBound = true;

    function getEls() {
        return {
            modal: document.getElementById('agriMobileDownloadModal'),
            backdrop: document.getElementById('agriModalBackdrop'),
            panel: document.getElementById('agriModalPanel')
        };
    }

    function openModal() {
        const { modal, backdrop, panel } = getEls();
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(() => {
            if (backdrop) backdrop.classList.remove('opacity-0');
            if (panel) {
                panel.classList.remove('opacity-0', 'scale-95');
                panel.classList.add('opacity-100', 'scale-100');
            }
        });
    }

    function closeModal() {
        const { modal, backdrop, panel } = getEls();
        if (!modal) return;
        if (backdrop) backdrop.classList.add('opacity-0');
        if (panel) {
            panel.classList.add('opacity-0', 'scale-95');
            panel.classList.remove('opacity-100', 'scale-100');
        }
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }, 180);
    }

    window.openAgriMobileDownloadModal = openModal;
    window.closeAgriMobileDownloadModal = closeModal;

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-open-mobile-modal]');
        if (trigger) {
            e.preventDefault();
            openModal();
            return;
        }
        if (e.target.closest('#agriModalCloseBtn') || e.target.closest('#agriModalLaterBtn') || e.target.id === 'agriModalBackdrop') {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });

    document.addEventListener('DOMContentLoaded', function () {
        const { modal } = getEls();
        if (modal && modal.dataset.autoOpen === '1') {
            setTimeout(openModal, 450);
        }
    });
})();
</script>
