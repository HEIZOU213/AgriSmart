{{-- Widget Asisten Virtual (chatbot). Hanya untuk pekebun yang login; memakai sesi + CSRF, tanpa token di browser. --}}
@auth
    @if(in_array(auth()->user()->role, ['pekebun', 'petani'], true) && \Illuminate\Support\Facades\Route::has('portal.asisten.pesan'))
        <link rel="stylesheet" href="{{ asset('chatbot/widget.css') }}?v={{ @filemtime(public_path('chatbot/widget.css')) }}">
        @if($naik ?? false)
            {{-- Halaman yang punya tombol/bilah sendiri di bawah layar kecil: widget digeser ke atasnya. --}}
            <style>@media (max-width:1023px){body #cbw-root{bottom:96px}}</style>
        @endif
        <script src="{{ asset('chatbot/widget.js') }}?v={{ @filemtime(public_path('chatbot/widget.js')) }}" data-asisten
                data-endpoint="{{ route('portal.asisten.pesan') }}"
                data-riwayat="{{ route('portal.asisten.riwayat') }}"
                data-baru="{{ route('portal.asisten.baru') }}"
                data-csrf="{{ csrf_token() }}" defer></script>
    @endif
@endauth
