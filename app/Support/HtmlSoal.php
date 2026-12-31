<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitasi dan render aman HTML ringan untuk konten soal/wacana/pembahasan
 * (tebal, miring, garis bawah, sub/sup, daftar, tabel, rata teks, Arab/RTL).
 * Teks biasa tanpa tag HTML tetap dirender sama seperti nl2br(e(...)).
 */
class HtmlSoal
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'del',
        'sub', 'sup', 'ul', 'ol', 'li', 'blockquote', 'hr',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'h3', 'h4', 'code', 'pre',
    ];

    private const ALLOWED_ATTRS = [
        'dir', 'style', 'colspan', 'rowspan', 'align',
    ];

    private const ALLOWED_STYLE_PROPS = [
        'text-align' => '/^(left|right|center|justify)$/i',
        'direction' => '/^(ltr|rtl)$/i',
        'font-weight' => '/^(bold|normal|[4-7]00)$/i',
        'font-style' => '/^(italic|normal)$/i',
        'text-decoration' => '/^(underline|line-through|none)$/i',
        'border' => '/^1px solid #[0-9a-f]{3,6}$/i',
        'padding' => '/^[0-9.]+(px|rem|em)(\s+[0-9.]+(px|rem|em))?$/i',
    ];

    public static function punyaHtml(?string $text): bool
    {
        return $text !== null && preg_match('/<\/?[a-z][a-z0-9]*\b[^>]*>/i', $text) === 1;
    }

    /** Bersihkan HTML berbahaya (XSS) sambil mempertahankan pemformatan soal yang aman. */
    public static function sanitasi(?string $html): string
    {
        $html = (string) $html;
        if ($html === '' || ! self::punyaHtml($html)) {
            return $html;
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__root__">' . $html . '</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('__root__');
        if (! $root) {
            return strip_tags($html);
        }

        self::bersihkanNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return $output;
    }

    /** Render konten soal ke HTML aman untuk ditampilkan di Blade. */
    public static function render(?string $text): string
    {
        $text = (string) $text;
        if ($text === '') {
            return '';
        }

        if (! self::punyaHtml($text)) {
            return nl2br(e($text));
        }

        return self::sanitasi($text);
    }

    /** Cuplikan teks polos (tanpa tag HTML) untuk tampilan ringkas di daftar. */
    public static function ringkas(?string $text, int $limit = 120): string
    {
        $plain = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim(preg_replace('/\s+/', ' ', $plain));

        return mb_strimwidth($plain, 0, $limit, '…');
    }

    private static function bersihkanNode(DOMNode $node): void
    {
        $hapus = [];
        $children = iterator_to_array($node->childNodes);

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $hapus[] = $child;

                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            /** @var DOMElement $child */
            $tag = strtolower($child->tagName);

            // Buang tag berbahaya beserta seluruh isinya
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select'], true)) {
                $hapus[] = $child;

                continue;
            }

            self::bersihkanNode($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Pertahankan isi teks/child yang aman, lepas tag-nya saja
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $hapus[] = $child;

                continue;
            }

            // Filter atribut
            $attrsToRemove = [];
            foreach ($child->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                $val = trim($attr->nodeValue);

                if (! in_array($name, self::ALLOWED_ATTRS, true)) {
                    $attrsToRemove[] = $attr->nodeName;

                    continue;
                }

                if ($name === 'dir' && ! in_array(strtolower($val), ['ltr', 'rtl', 'auto'], true)) {
                    $attrsToRemove[] = $attr->nodeName;
                } elseif ($name === 'align' && ! in_array(strtolower($val), ['left', 'right', 'center', 'justify'], true)) {
                    $attrsToRemove[] = $attr->nodeName;
                } elseif (in_array($name, ['colspan', 'rowspan'], true) && (! ctype_digit($val) || (int) $val < 1 || (int) $val > 50)) {
                    $attrsToRemove[] = $attr->nodeName;
                } elseif ($name === 'style') {
                    $cleanStyle = self::bersihkanStyle($val);
                    if ($cleanStyle === '') {
                        $attrsToRemove[] = $attr->nodeName;
                    } else {
                        $child->setAttribute('style', $cleanStyle);
                    }
                }
            }

            foreach ($attrsToRemove as $attrName) {
                $child->removeAttribute($attrName);
            }
        }

        foreach ($hapus as $n) {
            if ($n->parentNode) {
                $n->parentNode->removeChild($n);
            }
        }
    }

    private static function bersihkanStyle(string $style): string
    {
        $ok = [];
        foreach (explode(';', $style) as $part) {
            if (! str_contains($part, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $part, 2));
            $prop = strtolower($prop);
            if (isset(self::ALLOWED_STYLE_PROPS[$prop]) && preg_match(self::ALLOWED_STYLE_PROPS[$prop], $val)) {
                $ok[] = "{$prop}: {$val}";
            }
        }

        return implode('; ', $ok);
    }
}
