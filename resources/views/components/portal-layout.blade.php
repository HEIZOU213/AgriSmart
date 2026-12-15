@props(['portalName' => '', 'menuItems' => [], 'pageTitle' => '', 'title' => ''])

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?: $pageTitle }} - {{ config('app.name', 'AgriSmart') }}</title>
    <x-favicon />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" integrity="sha384-/rJKQnzOkEo+daG0jMjU1IwwY9unxt1NBw3Ef2fmOJ3PW/TfAg2KXVoWwMZQZtw9" crossorigin="anonymous" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f8fafc; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>

    @stack('styles')
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800" x-data="{ sidebarOpen: false }">
    <x-preloader />

    {{-- Navbar --}}
    <x-app-navbar role="petani" />

    <div class="flex h-screen pt-16 lg:pt-20 overflow-hidden">

        {{-- ===================== SIDEBAR DESKTOP ===================== --}}
        <aside class="hidden lg:flex flex-col w-64 bg-white border-r border-slate-200 flex-shrink-0">
            {{-- Scrollable area: Portal badge + menu items --}}
            <div class="flex-1 overflow-y-auto px-3.5 py-5">

                {{-- Portal Badge --}}
                <div class="px-3 pb-2.5 mb-3 border-b border-slate-100">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Portal Aktif</p>
                </div>

                {{-- Menus --}}
                <nav class="space-y-1">
                    @foreach($menuItems as $item)
                        @php
                            $isActive = request()->routeIs($item['match'] ?? $item['route']);
                        @endphp
                        <a href="{{ route($item['route']) }}"
                           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13.5px] transition-colors duration-150 border {{ $isActive ? 'bg-green-50 text-green-800 font-bold border-green-200' : 'text-slate-600 font-medium border-transparent hover:bg-slate-50 hover:text-slate-900' }}">
                            <span class="w-5 h-5 flex items-center justify-center flex-shrink-0 [&>svg]:w-[18px] [&>svg]:h-[18px] {{ $isActive ? 'text-green-600' : 'text-slate-400 group-hover:text-slate-600' }}">{!! $item['icon'] !!}</span>
                            <span class="truncate flex-1">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            {{-- Pinned: Back to Portal Selection (always visible at bottom) --}}
            <div class="flex-shrink-0 p-3.5 border-t border-slate-200 bg-slate-50/60">
                <a href="{{ route('portal.index') }}" class="flex items-center justify-center gap-2 w-full px-3.5 py-2.5 text-xs font-bold text-slate-600 hover:text-green-700 bg-white hover:bg-green-50 border border-slate-200 hover:border-green-200 rounded-xl transition-colors shadow-sm">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Portal</span>
                </a>
            </div>
        </aside>

        {{-- ===================== SIDEBAR MOBILE (Drawer) ===================== --}}
        <div x-show="$store.sidebar?.open || sidebarOpen" class="lg:hidden relative z-50" x-cloak>
            {{-- Backdrop --}}
            <div x-show="$store.sidebar?.open || sidebarOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/50" @click="if ($store.sidebar) $store.sidebar.open = false; sidebarOpen = false"></div>

            {{-- Panel --}}
            <aside x-show="$store.sidebar?.open || sidebarOpen"
                   x-transition:enter="transition ease-out duration-300"
                   x-transition:enter-start="-translate-x-full"
                   x-transition:enter-end="translate-x-0"
                   x-transition:leave="transition ease-in duration-200"
                   x-transition:leave-start="translate-x-0"
                   x-transition:leave-end="-translate-x-full"
                   class="fixed inset-y-0 left-0 w-72 bg-white border-r border-slate-200 shadow-2xl flex flex-col z-50">

                <div class="flex items-center justify-between px-4 py-3.5 border-b border-slate-100">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Portal Aktif</span>
                    <button @click="if ($store.sidebar) $store.sidebar.open = false; sidebarOpen = false" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Scrollable nav --}}
                <div class="flex-1 overflow-y-auto px-3.5 py-4">
                    <nav class="space-y-1">
                        @foreach($menuItems as $item)
                            @php $isActive = request()->routeIs($item['match'] ?? $item['route']); @endphp
                            <a href="{{ route($item['route']) }}"
                               @click="if ($store.sidebar) $store.sidebar.open = false; sidebarOpen = false"
                               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13.5px] transition-colors duration-150 border {{ $isActive ? 'bg-green-50 text-green-800 font-bold border-green-200' : 'text-slate-600 font-medium border-transparent hover:bg-slate-50 hover:text-slate-900' }}">
                                <span class="w-5 h-5 flex items-center justify-center flex-shrink-0 [&>svg]:w-[18px] [&>svg]:h-[18px] {{ $isActive ? 'text-green-600' : 'text-slate-400 group-hover:text-slate-600' }}">{!! $item['icon'] !!}</span>
                                <span class="truncate flex-1">{{ $item['label'] }}</span>
                                @if($isActive)
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-600 flex-shrink-0"></span>
                                @endif
                            </a>
                        @endforeach
                    </nav>
                </div>

                {{-- Pinned: Back to Portal (always visible at bottom) --}}
                <div class="flex-shrink-0 p-3.5 border-t border-slate-200 bg-slate-50/60">
                    <a href="{{ route('portal.index') }}" class="flex items-center justify-center gap-2 w-full px-3.5 py-2.5 text-xs font-bold text-slate-600 hover:text-green-700 bg-white hover:bg-green-50 border border-slate-200 hover:border-green-200 rounded-xl transition-colors shadow-sm">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span>Kembali ke Portal</span>
                    </a>
                </div>
            </aside>
        </div>

        {{-- ===================== MAIN CONTENT ===================== --}}
        <div class="flex-1 flex flex-col overflow-hidden">

            {{-- Page Header --}}
            <header class="bg-white border-b border-slate-200 px-4 lg:px-6 py-3.5 flex flex-wrap items-center justify-between gap-3 flex-shrink-0">
                <div class="min-w-0">
                    <h1 class="text-[11px] font-bold text-green-700 uppercase tracking-widest truncate">{{ $pageTitle }}</h1>
                </div>

                <div class="flex items-center gap-2.5 flex-shrink-0">
                    @isset($headerActions)
                        <div class="flex items-center gap-2">{{ $headerActions }}</div>
                    @endisset
                    <div class="inline-flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5">
                        <span class="text-xs font-bold text-slate-700">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    </div>
                </div>
            </header>

            {{-- Scrollable Content --}}
            <main class="flex-1 overflow-y-auto bg-slate-50">
                <div class="p-4 lg:p-6">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" integrity="sha384-wziAfh6b/qT+3LrqebF9WeK4+J5sehS6FA10J1t3a866kJ/fvU5UwofWnQyzLtwu" crossorigin="anonymous"></script>
    <script nonce="{{ $cspNonce ?? '' }}">AOS.init({ once: true, duration: 500 });</script>
    @include('partials.asisten-widget')
    @stack('scripts')

</body>
</html>
