<?php

/**
 * Pengaturan header keamanan (dipakai App\Http\Middleware\SecurityHeaders).
 *
 * csp_mode:
 *   enforce     -> Content-Security-Policy (default, sesuai proposal)
 *   report-only -> Content-Security-Policy-Report-Only (hanya melaporkan di console browser, tidak memblokir)
 *   off         -> tanpa CSP
 *
 * Halaman web memakai skrip/gaya inline dan beberapa CDN (Tailwind CDN, Leaflet/unpkg, jQuery, Midtrans Snap),
 * sehingga 'unsafe-inline' masih diperlukan pada script-src/style-src. Endpoint API (JSON) memakai CSP ketat
 * (default-src 'none'). Menghapus 'unsafe-inline' membutuhkan nonce + memindahkan skrip inline (di luar lingkup modul chatbot).
 */
return [
    'csp_mode' => env('CSP_MODE', 'enforce'),

    'cdn' => [
        'script' => [
            'https://unpkg.com', 'https://cdn.tailwindcss.com', 'https://cdn.jsdelivr.net',
            'https://code.jquery.com', 'https://cdnjs.cloudflare.com', 'https://*.midtrans.com',
        ],
        'style' => [
            'https://fonts.googleapis.com', 'https://fonts.bunny.net', 'https://unpkg.com',
            'https://cdn.jsdelivr.net', 'https://cdnjs.cloudflare.com',
        ],
        'font' => ['https://fonts.gstatic.com', 'https://fonts.bunny.net', 'https://cdnjs.cloudflare.com', 'https://cdn.jsdelivr.net'],
        'connect' => ['https://*.midtrans.com', 'https://unpkg.com', 'https://cdn.jsdelivr.net', 'https://cdn.tailwindcss.com'],
        'frame' => ['https://www.google.com', 'https://maps.google.com', 'https://www.youtube.com', 'https://youtube.com', 'https://*.midtrans.com'],
        'media' => ['https://assets.mixkit.co'],
    ],
];
