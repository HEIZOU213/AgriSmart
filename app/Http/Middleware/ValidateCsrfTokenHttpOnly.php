<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Sama seperti ValidateCsrfToken bawaan Laravel, tetapi cookie XSRF-TOKEN diberi flag HttpOnly
 * (temuan OWASP ZAP "Cookie No HttpOnly Flag").
 *
 * Aman karena seluruh fetch/AJAX di aplikasi ini mengirim token dari <meta name="csrf-token">
 * atau csrf_token() lewat header X-CSRF-TOKEN, bukan dengan membaca cookie XSRF-TOKEN.
 * Jika suatu saat dipakai SPA/axios yang membaca cookie, kembalikan ke middleware bawaan.
 */
class ValidateCsrfTokenHttpOnly extends ValidateCsrfToken
{
    protected function newCookie($request, $config)
    {
        return new Cookie(
            'XSRF-TOKEN',
            $request->session()->token(),
            $this->availableAt(60 * $config['lifetime']),
            $config['path'],
            $config['domain'],
            $config['secure'],
            true,
            false,
            $config['same_site'] ?? null,
            $config['partitioned'] ?? false
        );
    }
}
