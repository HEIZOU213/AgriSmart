<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Temuan OWASP ZAP: API chatbot mengirim Access-Control-Allow-Origin: *.
 * Setelah config/cors.php ditambahkan, hanya origin yang didaftarkan yang boleh membaca respons.
 */
class CorsApiTest extends TestCase
{
    public function test_origin_asing_tidak_mendapat_header_cors(): void
    {
        $res = $this->withHeaders(['Origin' => 'https://situs-jahat.example'])
            ->getJson('/api/chatbot/bibit');

        // Dengan satu origin terdaftar, library CORS mengirim origin itu (bukan '*'); browser memblokir
        // origin asing karena nilainya tidak sama dengan Origin permintaan.
        $acao = $res->headers->get('Access-Control-Allow-Origin');
        $this->assertNotSame('*', $acao);
        $this->assertNotSame('https://situs-jahat.example', $acao);
    }

    public function test_origin_aplikasi_sendiri_diizinkan_pada_preflight(): void
    {
        $origin = rtrim((string) config('app.url'), '/');

        $res = $this->withHeaders([
            'Origin' => $origin,
            'Access-Control-Request-Method' => 'POST',
        ])->call('OPTIONS', '/api/chatbot/bibit');

        $this->assertSame($origin, $res->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_konfigurasi_tidak_memakai_wildcard(): void
    {
        $this->assertNotContains('*', config('cors.allowed_origins'));
        $this->assertFalse(config('cors.supports_credentials'));
    }
}
