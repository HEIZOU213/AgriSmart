<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Pembersih HTML berbasis daftar putih untuk konten yang ditulis admin (artikel edukasi).
 * Membuang <script>, <iframe>, handler on*, javascript:/data: URL, dan atribut style; tag dan atribut aman dipertahankan.
 * Konten edukasi ditampilkan tanpa escape ({!! !!}) sehingga tanpa ini sebuah akun admin yang diambil alih
 * dapat menanam XSS tersimpan ke semua pengunjung.
 */
class HtmlBersih
{
    private const TAG = [
        'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'small', 'mark',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code',
        'a', 'img', 'figure', 'figcaption', 'span', 'div',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
    ];

    /** Tag yang dibuang berikut seluruh isinya. */
    private const BUANG_ISI = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'svg', 'math', 'base', 'noscript', 'template'];

    private const ATRIBUT = [
        '*' => ['class', 'title'],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
    ];

    public static function bersihkan(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="__akar">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        $akar = $dom->getElementById('__akar');
        if (! $akar) {
            return e(strip_tags($html));
        }
        self::telusuri($akar);

        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }

        return $hasil;
    }

    private static function telusuri(DOMNode $simpul): void
    {
        foreach (iterator_to_array($simpul->childNodes) as $anak) {
            if (! $anak instanceof DOMElement) {
                if ($anak->nodeType === XML_COMMENT_NODE || $anak->nodeType === XML_PI_NODE) {
                    $simpul->removeChild($anak);
                }

                continue;
            }

            $tag = strtolower($anak->tagName);

            if (in_array($tag, self::BUANG_ISI, true)) {
                $simpul->removeChild($anak);

                continue;
            }

            self::telusuri($anak);

            if (! in_array($tag, self::TAG, true)) {
                // tag tak dikenal: buang pembungkusnya, pertahankan isi (teks) yang sudah dibersihkan
                while ($anak->firstChild) {
                    $simpul->insertBefore($anak->firstChild, $anak);
                }
                $simpul->removeChild($anak);

                continue;
            }

            self::bersihkanAtribut($anak, $tag);
        }
    }

    private static function bersihkanAtribut(DOMElement $el, string $tag): void
    {
        $boleh = array_merge(self::ATRIBUT['*'], self::ATRIBUT[$tag] ?? []);

        foreach (iterator_to_array($el->attributes) as $atr) {
            $nama = strtolower($atr->nodeName);
            if (! in_array($nama, $boleh, true)) {
                $el->removeAttribute($atr->nodeName);

                continue;
            }
            if (in_array($nama, ['href', 'src'], true) && ! self::urlAman((string) $atr->nodeValue, $nama === 'src')) {
                $el->removeAttribute($atr->nodeName);
            }
        }

        if ($tag === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('rel', 'noopener noreferrer nofollow');
            if ($el->getAttribute('target') !== '_blank') {
                $el->removeAttribute('target');
            }
        }
    }

    private static function urlAman(string $url, bool $gambar): bool
    {
        // buang karakter kontrol/spasi yang dipakai untuk menyamarkan "java\tscript:"
        $bersih = strtolower(preg_replace('/[\x00-\x20\x7f]+/', '', html_entity_decode($url)));
        if ($bersih === '') {
            return false;
        }
        if (preg_match('#^(https?:)?//#', $bersih) || str_starts_with($bersih, '/') || str_starts_with($bersih, '#')) {
            return true;
        }
        if (! $gambar && (str_starts_with($bersih, 'mailto:') || str_starts_with($bersih, 'tel:'))) {
            return true;
        }

        return ! preg_match('/^[a-z][a-z0-9+.\-]*:/', $bersih);   // tanpa skema = URL relatif; skema lain (javascript:, data:, vbscript:) ditolak
    }
}
