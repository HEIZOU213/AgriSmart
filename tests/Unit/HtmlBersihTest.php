<?php

namespace Tests\Unit;

use App\Support\HtmlBersih;
use PHPUnit\Framework\TestCase;

class HtmlBersihTest extends TestCase
{
    public function test_membuang_script_dan_handler_dan_url_berbahaya(): void
    {
        $kotor = '<p onclick="alert(1)">Halo <script>alert(1)</script><b>tebal</b></p>'
            . '<a href="javascript:alert(1)">x</a><a href=" JaVa&#x09;script:alert(1)">y</a>'
            . '<img src="x" onerror="alert(1)"><img src="data:text/html;base64,AAAA">'
            . '<iframe src="https://evil.example"></iframe><svg onload="alert(1)"></svg>'
            . '<div style="background:url(javascript:alert(1))">z</div><!-- komentar -->';
        $bersih = HtmlBersih::bersihkan($kotor);

        foreach (['<script', 'onclick', 'onerror', 'onload', 'javascript', 'java', '<iframe', '<svg', 'data:text', 'style=', '<!--'] as $buruk) {
            $this->assertStringNotContainsStringIgnoringCase($buruk, $bersih, $buruk);
        }
        $this->assertStringContainsString('<b>tebal</b>', $bersih);
        $this->assertStringContainsString('Halo', $bersih);
    }

    public function test_mempertahankan_format_yang_sah(): void
    {
        $sah = '<h2>Judul</h2><ul><li>satu</li><li>dua</li></ul><p>Baca <a href="https://contoh.id/a">di sini</a> '
            . '<img src="/storage/foto.jpg" alt="foto"></p><table><tr><td colspan="2">sel</td></tr></table>';
        $bersih = HtmlBersih::bersihkan($sah);

        $this->assertStringContainsString('<h2>Judul</h2>', $bersih);
        $this->assertStringContainsString('<li>dua</li>', $bersih);
        $this->assertStringContainsString('href="https://contoh.id/a"', $bersih);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $bersih);
        $this->assertStringContainsString('src="/storage/foto.jpg"', $bersih);
        $this->assertStringContainsString('colspan="2"', $bersih);
    }

    public function test_kosong_dan_teks_biasa(): void
    {
        $this->assertSame('', HtmlBersih::bersihkan(null));
        $this->assertSame('', HtmlBersih::bersihkan('   '));
        $this->assertStringContainsString('Teks biasa &amp; aman', HtmlBersih::bersihkan('Teks biasa & aman'));
    }
}
