{{--
    Kerangka halaman galat AgriSmart. Sengaja berdiri sendiri (tanpa Vite, sesi, basis data, atau data pengguna)
    supaya tetap tampil walau bagian lain aplikasi sedang bermasalah. Jangan menampilkan pesan pengecualian di sini:
    rincian teknis hanya boleh masuk ke log.
    Section: kode, judul, pesan; opsional: ulang (ganti tombol "Halaman Sebelumnya" dengan "Muat Ulang Halaman"), bantuan.
--}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('kode') @yield('judul') - AgriSmart</title>
    <x-favicon />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --hijau-50: #f0fdf4; --hijau-100: #dcfce7; --hijau-500: #22c55e; --hijau-600: #16a34a;
            --hijau-700: #15803d; --hijau-900: #14532d; --teks: #1f2937; --teks-redup: #4b5563;
        }
        * { box-sizing: border-box; margin: 0; }
        html, body { min-height: 100%; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            color: var(--teks); background: linear-gradient(160deg, var(--hijau-50) 0%, #ffffff 55%, #ecfdf5 100%);
            min-height: 100vh; display: flex; flex-direction: column; overflow-x: hidden; position: relative;
            -webkit-font-smoothing: antialiased;
        }
        .latar { position: fixed; inset: 0; overflow: hidden; z-index: 0; pointer-events: none; }
        .blob { position: absolute; border-radius: 50%; filter: blur(60px); opacity: .5; z-index: 0; animation: melayang 9s ease-in-out infinite; }
        .blob.a { width: 280px; height: 280px; background: #bbf7d0; top: -70px; left: -70px; }
        .blob.b { width: 240px; height: 240px; background: #a7f3d0; top: 18%; right: -60px; animation-delay: 2s; }
        .blob.c { width: 300px; height: 300px; background: #99f6e4; bottom: -90px; left: 25%; animation-delay: 4s; opacity: .35; }
        @keyframes melayang { 0%, 100% { transform: translate(0, 0) scale(1); } 50% { transform: translate(18px, -14px) scale(1.06); } }
        header { position: relative; z-index: 1; padding: 20px 24px; }
        header a { display: inline-block; }
        header img { height: 40px; width: auto; display: block; }
        main { position: relative; z-index: 1; flex: 1; display: flex; align-items: center; justify-content: center; padding: 16px 20px 40px; }
        .kartu {
            width: 100%; max-width: 560px; text-align: center; background: rgba(255, 255, 255, .86);
            border: 1px solid var(--hijau-100); border-radius: 28px; padding: 40px 32px 34px;
            box-shadow: 0 20px 50px -20px rgba(22, 101, 52, .25); backdrop-filter: blur(6px);
        }
        .ikon { width: 72px; height: 72px; margin: 0 auto 8px; color: var(--hijau-600); }
        .kode {
            font-size: clamp(64px, 18vw, 104px); font-weight: 800; line-height: 1; letter-spacing: -2px;
            background: linear-gradient(135deg, var(--hijau-700), var(--hijau-500)); -webkit-background-clip: text; background-clip: text;
            color: transparent; -webkit-text-fill-color: transparent;
        }
        h1 { margin-top: 10px; font-size: clamp(20px, 4.6vw, 26px); font-weight: 700; color: var(--hijau-900); }
        p.pesan { margin: 12px auto 0; max-width: 440px; font-size: 15px; line-height: 1.65; color: var(--teks-redup); }
        .aksi { margin-top: 28px; display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; }
        .tombol {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 22px; border-radius: 14px;
            font: inherit; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; border: 1.5px solid transparent;
            transition: transform .15s ease, background-color .15s ease, box-shadow .15s ease;
        }
        .tombol:focus-visible { outline: 3px solid #86efac; outline-offset: 2px; }
        .tombol.utama { background: var(--hijau-600); color: #fff; box-shadow: 0 8px 18px -8px rgba(22, 163, 74, .7); }
        .tombol.utama:hover { background: var(--hijau-700); transform: translateY(-1px); }
        .tombol.kedua { background: #fff; color: var(--hijau-700); border-color: #bbf7d0; }
        .tombol.kedua:hover { background: var(--hijau-50); transform: translateY(-1px); }
        .bantuan { margin-top: 22px; font-size: 12.5px; color: #6b7280; }
        footer { position: relative; z-index: 1; text-align: center; padding: 0 16px 22px; font-size: 12.5px; color: #6b7280; }
        @media (max-width: 480px) { .kartu { padding: 32px 20px 28px; border-radius: 22px; } .tombol { width: 100%; } }
        @media (prefers-reduced-motion: reduce) { .blob { animation: none; } .tombol { transition: none; } }
    </style>
</head>

<body>
    <div class="latar" aria-hidden="true"><div class="blob a"></div><div class="blob b"></div><div class="blob c"></div></div>

    <header>
        <a href="{{ url('/') }}" aria-label="AgriSmart, ke beranda"><img src="{{ asset('images/nav-logo.png') }}" alt="AgriSmart"></a>
    </header>

    <main>
        <section class="kartu" role="alert" aria-live="polite">
            <svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10Z"/><path d="M2 21c0-3 1.9-5.5 6-6.5 3-.8 5-2.5 6-5"/>
            </svg>
            <div class="kode">@yield('kode')</div>
            <h1>@yield('judul')</h1>
            <p class="pesan">@yield('pesan')</p>

            <div class="aksi">
                <a class="tombol utama" href="{{ url('/') }}">Kembali ke Beranda</a>
                @hasSection('ulang')
                    <button type="button" class="tombol kedua" onclick="window.location.reload()">Muat Ulang Halaman</button>
                @else
                    <button type="button" class="tombol kedua" onclick="if (history.length > 1) { history.back(); } else { window.location.href = '{{ url('/') }}'; }">Halaman Sebelumnya</button>
                @endif
            </div>
            @hasSection('bantuan')
                <p class="bantuan">@yield('bantuan')</p>
            @endif
        </section>
    </main>

    <footer>&copy; {{ date('Y') }} AgriSmart &middot; Perkebunan Durian Cerdas</footer>
</body>

</html>
