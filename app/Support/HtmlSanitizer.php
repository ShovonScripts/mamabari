<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

final class HtmlSanitizer
{
    /**
     * Tags removed completely along with their subtree.
     *
     * @var list<string>
     */
    private const FORBIDDEN_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'applet',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'option',
        'meta',
        'link',
        'base',
        'svg',
        'math',
    ];

    /**
     * Safe HTML attributes permitted on remaining elements.
     *
     * @var list<string>
     */
    private const ALLOWED_ATTRIBUTES = [
        'href',
        'src',
        'alt',
        'title',
        'class',
        'id',
        'colspan',
        'rowspan',
        'scope',
        'target',
        'rel',
        'width',
        'height',
        'loading',
        'decoding',
    ];

    public static function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        if (trim($html) === '') {
            return '';
        }

        $previousState = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<?xml encoding="utf-8" ?><div id="mb-sanitize-root">'.$html.'</div>';
            $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

            $root = $dom->getElementById('mb-sanitize-root');
            if ($root === null) {
                return strip_tags($html);
            }

            self::sanitizeNode($root);

            $output = '';
            foreach ($root->childNodes as $child) {
                $output .= (string) $dom->saveHTML($child);
            }

            return $output;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
        }
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::FORBIDDEN_TAGS, true)) {
                $node->removeChild($child);

                continue;
            }

            self::sanitizeAttributes($child, $tag);
            self::sanitizeNode($child);
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $toRemove = [];

        if ($element->hasAttributes()) {
            foreach ($element->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                $value = trim($attr->nodeValue ?? '');

                if (str_starts_with($name, 'on') || ! in_array($name, self::ALLOWED_ATTRIBUTES, true)) {
                    $toRemove[] = $attr->nodeName;

                    continue;
                }

                if (($name === 'href' || $name === 'src') && ! self::isSafeUrl($value)) {
                    $toRemove[] = $attr->nodeName;
                }
            }
        }

        foreach ($toRemove as $attrName) {
            $element->removeAttribute($attrName);
        }

        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        if ($url === '') {
            return true;
        }

        // Remove control characters and whitespace before scheme inspection
        $normalised = preg_replace('/[\x00-\x20]+/', '', $url) ?? '';
        if ($normalised === '') {
            return true;
        }

        if (str_starts_with($normalised, '/') || str_starts_with($normalised, '#')) {
            return ! str_starts_with($normalised, '//');
        }

        $scheme = parse_url($normalised, PHP_URL_SCHEME);
        if (! is_string($scheme)) {
            return true;
        }

        return in_array(strtolower($scheme), ['http', 'https', 'mailto', 'tel'], true);
    }
}
