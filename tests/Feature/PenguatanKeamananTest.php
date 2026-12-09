<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Penguatan header/cookie berdasarkan temuan OWASP ZAP (selain CORS).
 */
class PenguatanKeamananTest extends TestCase
{
    public function test_redirect_tidak_membawa_isi_halaman(): void
    {
        $res = $this->get('/portal/asisten/riwayat'); // butuh login -> redirect ke /login

        $res->assertRedirect();
        $this->assertSame('', $res->getContent());
    }

    public function test_hsts_hanya_dikirim_pada_https(): void
    {
        $http = $this->get('/login');
        $this->assertNull($http->headers->get('Strict-Transport-Security'));

        $https = $this->get('https://localhost/login');
        $this->assertStringContainsString('max-age=31536000', (string) $https->headers->get('Strict-Transport-Security'));
    }

    public function test_cookie_xsrf_token_httponly(): void
    {
        $res = $this->get('/login');
        $cookie = collect($res->headers->getCookies())->first(fn ($c) => $c->getName() === 'XSRF-TOKEN');

        $this->assertNotNull($cookie, 'Cookie XSRF-TOKEN harus ada');
        $this->assertTrue($cookie->isHttpOnly());
    }

    public function test_cdn_berversi_memakai_sri(): void
    {
        $semua = '';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $f) {
            if ($f->isFile() && str_ends_with($f->getFilename(), '.php')) {
                $semua .= file_get_contents($f->getPathname());
            }
        }

        // setiap tag CDN berversi tetap harus punya integrity
        preg_match_all('#<(?:script|link)\b[^>]*(?:unpkg\.com|code\.jquery\.com|cdn\.jsdelivr\.net)[^>]*>#', $semua, $m);
        $this->assertNotEmpty($m[0]);
        foreach ($m[0] as $tag) {
            $this->assertStringContainsString('integrity="sha384-', $tag, $tag);
            $this->assertStringContainsString('crossorigin="anonymous"', $tag, $tag);
        }
        $this->assertStringNotContainsString('alpinejs@3.x.x', $semua);
    }
}
