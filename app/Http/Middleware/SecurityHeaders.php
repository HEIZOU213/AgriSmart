<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);
        \Illuminate\Support\Facades\View::share('cspNonce', $nonce);
        \Illuminate\Support\Facades\Vite::useCspNonce($nonce);

        $response = $next($request);

        if (!headers_sent()) {
            header_remove('X-Powered-By'); // jangan membocorkan versi PHP
        }

        // Pastikan ini adalah instance dari Illuminate\Http\Response sebelum memodifikasi header
        // karena kadang Response bisa berupa BinaryFileResponse (download) atau JsonResponse
        if (method_exists($response, 'header')) {
            $response->header('X-Frame-Options', 'SAMEORIGIN'); // Mencegah Clickjacking
            $response->header('X-XSS-Protection', '1; mode=block'); // Mencegah XSS (Browser Kuno)
            $response->header('X-Content-Type-Options', 'nosniff'); // Mencegah MIME Sniffing
            $response->header('Referrer-Policy', 'strict-origin-when-cross-origin'); // Melindungi referer
            $response->header('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

            // Content Security Policy (proposal 2.1.12 butir 5). Mode diatur lewat config/keamanan.php (env CSP_MODE).
            // Saat local dev memakai Vite HMR (public/hot, sering memakai IPv6 [::1]:5173 yang ditolak parser CSP Chromium),
            // turunkan ke Report-Only agar CSS/JS dev tidak terblokir; di testing/production tetap enforce.
            $mode = config('keamanan.csp_mode', 'enforce');
            if (app()->environment('local') && file_exists(public_path('hot')) && $mode === 'enforce') {
                $mode = 'report-only';
            }
            if ($mode !== 'off') {
                $nama = $mode === 'report-only' ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
                $response->header($nama, $request->is('api/*') ? $this->cspApi() : $this->cspWeb($nonce));
            }

            // HSTS hanya bila koneksi sudah HTTPS (di http lokal diabaikan browser, jadi tidak berbahaya).
            if ($request->isSecure()) {
                $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            }

            // Respons redirect tidak perlu isi: body HTML bawaan Laravel dilaporkan ZAP
            // sebagai "Big Redirect Detected" karena bisa membocorkan isi halaman.
            if ($response->isRedirection()) {
                $response->setContent('');
            }

            // Data percakapan/chatbot bersifat pribadi: jangan disimpan cache browser atau proxy.
            if ($request->is('api/chatbot/*') || $request->is('portal/asisten/*')) {
                $response->header('Cache-Control', 'no-store, private');
                $response->header('Pragma', 'no-cache');
            }
        }

        return $response;
    }

    /** API (JSON) tidak pernah menjadi dokumen yang dirender: blokir semuanya. */
    private function cspApi(): string
    {
        return "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'";
    }

    private function cspWeb(string $nonce): string
    {
        $c = config('keamanan.cdn');
        $j = fn (string $k) => implode(' ', $c[$k] ?? []);

        $viteHttp = '';
        $viteWs = '';
        if (app()->environment('local') && file_exists(public_path('hot'))) {
            $origins = ['http://localhost:5173', 'http://127.0.0.1:5173'];
            $wsOrigins = ['ws://localhost:5173', 'ws://127.0.0.1:5173'];
            $viteHttp = ' ' . implode(' ', $origins);
            $viteWs = ' ' . implode(' ', $wsOrigins);
        }

        return implode('; ', [
            "default-src 'self'",
            // Skrip inline memakai nonce per-request; 'unsafe-inline' dihapus dari script-src.
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval' " . $j('script') . $viteHttp,
            "style-src 'self' 'unsafe-inline' " . $j('style') . $viteHttp,
            "font-src 'self' data: " . $j('font') . $viteHttp,
            "img-src 'self' data: blob: https:" . $viteHttp,
            "media-src 'self' " . $j('media'),
            "connect-src 'self' " . $j('connect') . $viteHttp . $viteWs,
            "frame-src 'self' " . $j('frame'),
            "form-action 'self' https://*.midtrans.com",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }
}
