@php $menuItems = $menuItems ?? []; @endphp
<x-portal-layout portalName="Marketplace (Mobile)" pageTitle="Informasi Aplikasi Mobile" :menuItems="$menuItems">
    <div class="rounded-2xl bg-green-700 p-8 text-white shadow-sm border border-green-800">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-green-800 border border-green-500 text-xs font-bold uppercase tracking-wider mb-3">
            Eksklusif Aplikasi Mobile
        </span>
        <h2 class="text-2xl font-extrabold">Portal Marketplace Dipindahkan ke Aplikasi Android AgriSmart</h2>
        <p class="mt-2 text-sm text-green-100 max-w-2xl leading-relaxed">
            Pengelolaan produk, pesanan masuk, verifikasi bukti bayar transfer/DANA, dan scan QR E-Kuitansi petani kini tersedia langsung melalui aplikasi mobile AgriSmart.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('mobile.app', ['context' => 'petani']) }}" class="inline-flex items-center gap-2 px-6 py-3 bg-white text-green-800 text-sm font-extrabold rounded-xl shadow-sm hover:bg-green-50 transition-colors">
                Download Aplikasi Mobile
            </a>
            <a href="{{ route('portal.index') }}" class="inline-flex items-center gap-2 px-5 py-3 bg-green-800 hover:bg-green-900 text-white text-sm font-semibold rounded-xl border border-green-500 transition-colors">
                Kembali ke Pilihan Portal
            </a>
        </div>
    </div>
</x-portal-layout>
