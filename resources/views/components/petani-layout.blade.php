<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'AgriSmart') }} — Pekebun</title>
    <x-favicon />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet"/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.17.6/dist/cdn.min.js" integrity="sha384-xIMl+lkjsjDN8G/RIDBscY4bn6EwDgUiYfxXAt02gtaARqjJCvekwd9j1fMnY6n5x" crossorigin="anonymous"></script>
    <style>body{font-family:'Figtree',sans-serif;} [x-cloak]{display:none!important}</style>
</head>
<body class="font-sans antialiased bg-green-50 text-slate-800">
    <x-preloader />

{{-- Navbar terpadu (role pekebun durian) --}}
<x-app-navbar role="petani" />

{{-- ================================================================
     LAYOUT: Sidebar kiri (desktop) + Mobile sidebar (Alpine store)
     + Konten utama
     ================================================================ --}}
<div class="pt-16 lg:pt-20 flex h-screen overflow-hidden">

    {{-- ─── SIDEBAR DESKTOP (navigasi saja) ─── --}}
    <aside class="hidden lg:flex flex-col w-60 bg-white border-r border-slate-200 flex-shrink-0">
        {{-- Scrollable nav area --}}
        <div class="flex-1 overflow-y-auto p-3 pt-5">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-2 px-3">Navigasi</p>

            @php
                $petaniNav = [
                    ['label'=>'Aplikasi Mobile', 'route'=>'mobile.app', 'match'=>'mobile.*', 'badge'=>null, 'icon'=>'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z'],
                    ['label'=>'Chat',            'route'=>'chat.index', 'match'=>'chat.*',   'badge'=>'badge-chat-desktop', 'icon'=>'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
                ];
            @endphp

            <nav class="space-y-0.5">
                @foreach($petaniNav as $nav)
                    @php $active = request()->routeIs($nav['match']); @endphp
                    <a href="{{ route($nav['route']) }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-colors
                              {{ $active ? 'bg-green-50 text-green-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <span class="flex items-center gap-3">
                            <svg class="flex-shrink-0 {{ $active ? 'text-green-600' : 'text-slate-400' }}"
                                 style="width:1.125rem;height:1.125rem"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $nav['icon'] }}"/>
                            </svg>
                            {{ $nav['label'] }}
                        </span>
                        @if($nav['badge'])
                            <span id="{{ $nav['badge'] }}"
                                  class="hidden text-[10px] font-bold text-white bg-red-500 px-1.5 py-0.5 rounded-full leading-none">0</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- Pinned: Back to Portal (always visible at bottom) --}}
        <div class="flex-shrink-0 p-3 border-t border-slate-100 bg-white">
            <a href="{{ route('portal.index') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm font-bold text-slate-500 hover:text-slate-800 hover:bg-slate-50 rounded-xl transition-colors">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Kembali ke Portal
            </a>
        </div>
    </aside>

    {{-- ─── MOBILE SIDEBAR (Alpine store, dipicu navbar hamburger) ─── --}}
    {{-- Overlay --}}
    <div x-data x-show="$store.sidebar?.open"
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @click="$store.sidebar.open = false"
         class="lg:hidden fixed inset-0 top-16 bg-black/40 z-40"
         style="display:none">
    </div>

    {{-- Panel sidebar --}}
    <div x-data x-show="$store.sidebar?.open"
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="-translate-x-full opacity-0"
         x-transition:enter-end="translate-x-0 opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0 opacity-100"
         x-transition:leave-end="-translate-x-full opacity-0"
         class="lg:hidden fixed top-16 left-0 bottom-0 w-64 bg-white border-r border-green-100 shadow-xl z-50 flex flex-col"
         style="display:none">

        {{-- Scrollable nav area --}}
        <div class="flex-1 overflow-y-auto p-3 pt-4">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-2 px-3">Navigasi</p>
            <nav class="space-y-0.5">
                @foreach($petaniNav as $nav)
                    @php $active = request()->routeIs($nav['match']); @endphp
                    <a href="{{ route($nav['route']) }}" @click="$store.sidebar.open = false"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-colors
                              {{ $active ? 'bg-green-50 text-green-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <span class="flex items-center gap-3">
                            <svg class="flex-shrink-0 {{ $active ? 'text-green-600' : 'text-slate-400' }}"
                                 style="width:1.125rem;height:1.125rem"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $nav['icon'] }}"/>
                            </svg>
                            {{ $nav['label'] }}
                        </span>
                        @if($nav['badge'])
                            {{-- Badge mobile: IDs berbeda agar tidak konflik dengan desktop --}}
                            <span id="{{ str_replace('-desktop', '-mobile', $nav['badge']) }}"
                                  class="hidden text-[10px] font-bold text-white bg-red-500 px-1.5 py-0.5 rounded-full leading-none">0</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            {{-- Akun — hanya di mobile sidebar (desktop ada di dropdown navbar) --}}
            <div class="mt-4 pt-4 border-t border-slate-100 space-y-0.5">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-2 px-3">Akun</p>
                <a href="{{ route('profile.edit') }}" @click="$store.sidebar.open = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium
                          text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                    <svg class="flex-shrink-0 text-slate-400" style="width:1.125rem;height:1.125rem"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    Profil Saya
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" @click="$store.sidebar.open = false"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium
                                   text-red-600 hover:bg-red-50 transition-colors">
                        <svg class="flex-shrink-0" style="width:1.125rem;height:1.125rem"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                                  d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        {{-- Pinned: Back to Portal (always visible at bottom) --}}
        <div class="flex-shrink-0 p-3 border-t border-slate-100 bg-white">
            <a href="{{ route('portal.index') }}" @click="$store.sidebar.open = false"
               class="flex items-center gap-2.5 px-3 py-2 text-sm font-bold text-slate-500 hover:text-slate-800 hover:bg-slate-50 rounded-xl transition-colors">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Kembali ke Portal
            </a>
        </div>
    </div>

    {{-- ─── KONTEN UTAMA ─── --}}
    <div class="flex-1 overflow-y-auto bg-green-50/50">
        <div class="p-5 md:p-8">
            @if(isset($header))
                <h1 class="text-xl md:text-2xl font-bold text-slate-800 mb-6">{{ $header }}</h1>
            @endif
            {{ $slot }}
        </div>
    </div>

</div>

{{-- ─── Realtime notification polling ─── --}}
<script nonce="{{ $cspNonce ?? '' }}">
    function _updateBadge(id, count) {
        const el = document.getElementById(id);
        if (!el) return;
        if (count > 0) { el.textContent = count > 99 ? '99+' : count; el.classList.remove('hidden'); }
        else { el.classList.add('hidden'); }
    }
    function _checkNotif() {
        fetch('/api/cek-notifikasi')
            .then(r => r.ok ? r.json() : Promise.reject())
            .then(data => {
                _updateBadge('badge-pesanan-desktop', data.pesanan);
                _updateBadge('badge-pesanan-mobile',  data.pesanan);
                _updateBadge('badge-chat-desktop',    data.chat);
                _updateBadge('badge-chat-mobile',     data.chat);
                const hasNotif = (data.pesanan > 0 || data.chat > 0);
                const hb = document.getElementById('badge-hamburger');
                if (hb) hb.classList.toggle('hidden', !hasNotif);
            })
            .catch(() => {});
    }
    document.addEventListener('DOMContentLoaded', _checkNotif);
    setInterval(_checkNotif, 5000);
</script>

@include('partials.asisten-widget')
</body>
</html>

