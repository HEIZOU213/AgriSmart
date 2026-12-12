@php $menuItems = $menuItems ?? []; @endphp
<x-portal-layout portalName="Marketplace (Mobile)" pageTitle="Informasi Aplikasi Mobile" :menuItems="$menuItems">
    <div class="rounded-3xl bg-gradient-to-br from-green-700 via-green-600 to-emerald-600 p-8 text-white shadow-lg">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-xs font-bold uppercase tracking-wider mb-3">
            Eksklusif Aplikasi Mobile
        </span>
        <h2 class="text-2xl font-extrabold">Portal Marketplace Dipindahkan ke Aplikasi Android AgriSmart</h2>
        <p class="mt-2 text-sm text-emerald-50 max-w-2xl leading-relaxed">
            Pengelolaan produk, pesanan masuk, verifikasi bukti bayar transfer/DANA, dan scan QR E-Kuitansi petani kini tersedia langsung melalui aplikasi mobile AgriSmart.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('mobile.app', ['context' => 'petani']) }}" class="inline-flex items-center gap-2 px-6 py-3 bg-white text-green-800 text-sm font-bold rounded-xl shadow hover:bg-emerald-50 transition">
                Download Aplikasi Mobile
            </a>
            <a href="{{ route('portal.index') }}" class="inline-flex items-center gap-2 px-5 py-3 bg-emerald-800/60 hover:bg-emerald-800 text-white text-sm font-semibold rounded-xl border border-emerald-400/30 transition">
                Kembali ke Pilihan Portal
            </a>
        </div>
    </div>
</x-portal-layout>
