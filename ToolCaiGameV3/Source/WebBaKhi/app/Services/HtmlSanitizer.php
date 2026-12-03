<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'h2', 'h3', 'ul', 'ol', 'li', 'blockquote',
        'pre', 'code', 'a', 'img', 'span',
    ];

    private const DROP_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'noscript',
    ];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="utf-8" ?><!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body instanceof DOMElement) {
            return '';
        }

        self::sanitizeNode($body);

        $output = '';
        foreach ($body->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);
            if ($child === null) {
                continue;
            }

            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE || !$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                $node->removeChild($child);
                continue;
            }

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap disallowed tag: keep its sanitized text/children
                self::sanitizeNode($child);
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::sanitizeAttributes($child, $tag);
            self::sanitizeNode($child);
        }
    }

    private static function sanitizeAttributes(DOMElement $el, string $tag): void
    {
        $toRemove = [];
        foreach ($el->attributes as $attr) {
            $toRemove[] = $attr->name;
        }

        $kept = [];

        if ($tag === 'a' && $el->hasAttribute('href')) {
            $href = trim($el->getAttribute('href'));
            if (self::isSafeUrl($href, true)) {
                $kept['href'] = $href;
                $kept['target'] = '_blank';
                $kept['rel'] = 'noopener noreferrer nofollow';
            }
        } elseif ($tag === 'img' && $el->hasAttribute('src')) {
            $src = trim($el->getAttribute('src'));
            if (self::isSafeUrl($src, false)) {
                $kept['src'] = $src;
                if ($el->hasAttribute('alt')) {
                    $kept['alt'] = trim($el->getAttribute('alt'));
                }
            }
        } elseif ($tag === 'span' && $el->hasAttribute('style')) {
            $style = $el->getAttribute('style');
            if (preg_match('/(?:^|;)\s*color\s*:\s*(#[0-9a-fA-F]{3,6}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))\s*(?:;|$)/i', $style, $m)) {
                $kept['style'] = 'color: ' . $m[1];
            }
        }

        foreach ($toRemove as $name) {
            $el->removeAttribute($name);
        }
        foreach ($kept as $name => $val) {
            $el->setAttribute($name, $val);
        }
    }

    private static function isSafeUrl(string $url, bool $allowRelative): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }
        if ($allowRelative && str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }
        if (!$allowRelative && str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }
}
