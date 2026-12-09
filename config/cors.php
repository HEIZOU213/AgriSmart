<?php

/**
 * Pengaturan CORS (dipakai middleware HandleCors bawaan Laravel).
 *
 * Tanpa berkas ini Laravel memakai bawaan framework (allowed_origins = ['*']), sehingga setiap
 * situs mana pun dapat membaca respons /api/* dari browser pengguna (temuan OWASP ZAP
 * "Cross-Domain Misconfiguration" pada /api/chatbot/*).
 *
 * Widget chatbot dan portal berjalan satu origin dengan API, sehingga tidak memerlukan CORS.
 * Aplikasi mobile (native) tidak terikat CORS. Origin tambahan (mis. front-end terpisah)
 * didaftarkan lewat CORS_ALLOWED_ORIGINS, dipisah koma. Jangan memakai '*'.
 */
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) (env('CORS_ALLOWED_ORIGINS') ?: env('APP_URL', 'http://localhost')))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'X-Requested-With', 'X-CSRF-TOKEN', 'X-XSRF-TOKEN'],

    'exposed_headers' => [],

    'max_age' => 600,

    // Autentikasi memakai token Bearer, bukan cookie lintas situs.
    'supports_credentials' => false,
];
