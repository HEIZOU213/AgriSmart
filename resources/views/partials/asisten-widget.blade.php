{{-- Widget Asisten Virtual (chatbot). Hanya untuk pengguna login; memakai sesi + CSRF, tanpa token di browser. --}}
@auth
    @if(\Illuminate\Support\Facades\Route::has('portal.asisten.pesan'))
        <link rel="stylesheet" href="{{ asset('chatbot/widget.css') }}">
        <script src="{{ asset('chatbot/widget.js') }}" data-asisten
                data-endpoint="{{ route('portal.asisten.pesan') }}" data-csrf="{{ csrf_token() }}" defer></script>
    @endif
@endauth
