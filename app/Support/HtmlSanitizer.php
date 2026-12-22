<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i',
        'ul', 'ol', 'li', 'blockquote', 'a', 'figure', 'figcaption', 'img',
    ];

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $root = self::sanitize($html);

        return $root ? trim(self::innerHtml($root)) : '';
    }

    public static function journal(?string $html): array
    {
        $journal = ['intro' => '', 'sections' => []];
        if ($html === null || trim($html) === '') {
            return $journal;
        }

        $root = self::sanitize($html);
        if (! $root) {
            return $journal;
        }

        $headings = [];
        foreach ($root->childNodes as $child) {
            if ($child instanceof DOMElement && trim($child->textContent) !== '') {
                $headings[$child->tagName] = true;
            }
        }
        $sectionHeading = match (true) {
            isset($headings['h2']) => 'h2',
            isset($headings['h3']) => 'h3',
            default => 'h4',
        };

        $content = '';
        $heading = null;
        foreach ($root->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === $sectionHeading && trim($child->textContent) !== '') {
                if ($heading === null) {
                    $journal['intro'] = trim($content);
                } else {
                    $journal['sections'][] = ['heading' => $heading, 'content' => trim($content)];
                }
                $heading = self::innerHtml($child);
                $content = '';
            } else {
                $content .= $root->ownerDocument->saveHTML($child);
            }
        }

        if ($heading === null) {
            $journal['intro'] = trim($content);
        } else {
            $journal['sections'][] = ['heading' => $heading, 'content' => trim($content)];
        }

        return $journal;
    }

    private static function sanitize(string $html): ?DOMElement
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $wrapped = '<div>' . mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8') . '</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->documentElement;
        if ($root) {
            self::sanitizeNode($root);
        }

        return $root;
    }

    private static function innerHtml(DOMElement $element): string
    {
        $output = '';
        foreach ($element->childNodes as $child) {
            $output .= $element->ownerDocument->saveHTML($child);
        }

        return $output;
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! ($child instanceof DOMElement)) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg'], true)) {
                $node->removeChild($child);
                continue;
            }

            self::sanitizeNode($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            if ($tag === 'img' && ! self::isArticleImageUrl($child->getAttribute('src'))) {
                $node->removeChild($child);
                continue;
            }

            $attrsToRemove = [];
            foreach ($child->attributes as $attr) {
                $attrName = strtolower($attr->nodeName);
                if ($tag === 'a' && $attrName === 'href') {
                    $href = trim($attr->nodeValue);
                    if (! self::isSafeUrl($href)) {
                        $attrsToRemove[] = $attr->nodeName;
                    }
                    continue;
                }
                if ($tag === 'img' && (in_array($attrName, ['src', 'alt'], true)
                    || (in_array($attrName, ['width', 'height'], true) && preg_match('/^[1-9][0-9]{0,3}$/D', $attr->nodeValue)))) {
                    continue;
                }
                $attrsToRemove[] = $attr->nodeName;
            }

            foreach ($attrsToRemove as $attrName) {
                $child->removeAttribute($attrName);
            }

            if ($tag === 'a' && $child->hasAttribute('href')) {
                $child->setAttribute('rel', 'noopener noreferrer');
            }
            if ($tag === 'img') {
                $child->setAttribute('alt', $child->getAttribute('alt'));
                $child->setAttribute('loading', 'lazy');
                $child->setAttribute('decoding', 'async');
            }
        }
    }

    private static function isArticleImageUrl(string $url): bool
    {
        return preg_match('~^/(?:images|storage)/[a-z0-9/_-]+\.(?:webp|avif|jpe?g|png)$~iD', $url) === 1;
    }

    private static function isSafeUrl(string $url): bool
    {
        if ($url === '' || str_starts_with($url, '/')) {
            return true;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return in_array(strtolower((string) $scheme), ['http', 'https'], true);
    }
}
