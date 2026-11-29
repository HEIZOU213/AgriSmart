@php
    $menuItems = [[
        'label' => 'Asisten Virtual',
        'route' => 'portal.asisten',
        'icon'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>',
    ]];
@endphp
<x-portal-layout portalName="Asisten Virtual" pageTitle="Asisten Virtual" :menuItems="$menuItems">
    <link rel="stylesheet" href="{{ asset('chatbot/asisten.css') }}">

    <div class="bg-gradient-to-br from-green-700 via-green-600 to-emerald-600 rounded-3xl p-6 sm:p-8 text-white shadow-lg mb-6">
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Asisten Virtual</h1>
        <p class="text-emerald-100/90 text-sm mt-1.5 max-w-xl">
            Tanyakan stok bibit, jadwal perawatan, pertumbuhan pohon, biaya operasional, atau harga produk. Jawaban diambil dari data kebun Anda sendiri.
        </p>
    </div>

    <div id="asisten" class="asisten-box"
         data-endpoint="{{ route('portal.asisten.pesan') }}"
         data-csrf="{{ csrf_token() }}">
        <div id="asisten-log" class="asisten-log" aria-live="polite"></div>

        <div class="asisten-contoh" id="asisten-contoh">
            @foreach($contoh as $c)
                <button type="button" class="asisten-chip" data-q="{{ $c }}">{{ $c }}</button>
            @endforeach
        </div>

        <form id="asisten-form" class="asisten-form" autocomplete="off">
            <input id="asisten-input" type="text" maxlength="300" placeholder="Tulis pertanyaan..." aria-label="Pertanyaan" required>
            <button id="asisten-kirim" type="submit">Kirim</button>
        </form>
    </div>

    <p class="asisten-catatan">
        Asisten hanya menjawab seputar kebun durian di sistem ini. Informasi hama dan penyakit belum tersedia.
    </p>

    <script src="{{ asset('chatbot/asisten.js') }}" defer></script>
</x-portal-layout>
