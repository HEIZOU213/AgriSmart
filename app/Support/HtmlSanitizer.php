<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * Daftar tag HTML yang diizinkan untuk konten artikel edukasi.
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'blockquote', 'pre', 'code',
        'a', 'img',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'div', 'span', 'hr',
    ];

    /**
     * Tag berbahaya yang seluruh elemen dan isinya harus dihapus.
     */
    private const DROP_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed',
        'svg', 'math', 'form', 'input', 'textarea', 'select',
        'button', 'meta', 'link', 'base', 'noscript',
    ];

    /**
     * Atribut yang diizinkan per tag (atribut global: class, id? - batasi agar aman).
     */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'ol' => ['start', 'type'],
    ];

    /**
     * Bersihkan HTML dari skrip berbahaya dan atribut event handler.
     */
    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $previousErrors = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="utf-8" ?><div id="__sanitizer_root__">' . $html . '</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $root = $dom->getElementById('__sanitizer_root__');
        if (!$root) {
            return e($html);
        }

        self::sanitizeChildren($root);

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }

        return $result;
    }

    private static function sanitizeChildren(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }

            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                    $node->removeChild($child);
                    continue;
                }

                // Rekursif bersihkan child node terlebih dahulu
                self::sanitizeChildren($child);

                if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Tag tidak diizinkan (tetap simpan teks/anaknya yang aman, hapus wrapper tag)
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                self::sanitizeAttributes($child, $tag);
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowedForTag = self::ALLOWED_ATTRIBUTES[$tag] ?? [];
        $allowedGlobal = ['class'];
        $allowed = array_merge($allowedGlobal, $allowedForTag);

        $toRemove = [];
        foreach ($element->attributes as $attr) {
            $attrName = strtolower($attr->name);
            if (!in_array($attrName, $allowed, true)) {
                $toRemove[] = $attr->name;
            }
        }
        foreach ($toRemove as $attrName) {
            $element->removeAttribute($attrName);
        }

        if ($tag === 'a') {
            if ($element->hasAttribute('href')) {
                $href = trim($element->getAttribute('href'));
                if (!self::isSafeUrl($href)) {
                    $element->removeAttribute('href');
                }
            }
            if (strtolower($element->getAttribute('target')) === '_blank') {
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }

        if ($tag === 'img' && $element->hasAttribute('src')) {
            $src = trim($element->getAttribute('src'));
            if (!self::isSafeUrl($src)) {
                $element->removeAttribute('src');
            }
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        if ($url === '' || str_starts_with($url, '#')) {
            return true;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($scheme === null) {
            // Relatif tanpa skema seperti "edukasi/..." tidak mengandung ":" berbahaya
            return !str_contains($url, ':');
        }
        return in_array(strtolower($scheme), ['http', 'https'], true);
    }
}
