<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

final class PortfolioHtml
{
    private const TAGS = [
        'p', 'div', 'br', 'hr', 'b', 'strong', 'i', 'em', 'u', 's', 'small', 'mark',
        'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'code', 'pre', 'a',
    ];

    public static function safeLink(string $url): bool
    {
        if (preg_match('/[\x00-\x20\x7f]/', $url)) {
            return false;
        }
        if (str_starts_with($url, 'mailto:')) {
            return (bool) filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL);
        }
        if (str_starts_with($url, 'tel:')) {
            return (bool) preg_match('/^tel:\+?[\d().-]{4,30}$/D', $url);
        }

        return preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL);
    }

    public static function clean(?string $source): string
    {
        $source = trim((string) $source);
        if ($source === '') {
            return '';
        }

        $dom = new DOMDocument;
        $dom->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$source.'</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return trim(self::children($dom->getElementsByTagName('body')->item(0)));
    }

    // Reconstruct a small vocabulary from text and known elements, never serialize input attributes.
    private static function children(?DOMNode $parent): string
    {
        $html = '';
        foreach ($parent?->childNodes ?? [] as $node) {
            if ($node instanceof DOMText) {
                $html .= htmlspecialchars($node->data, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');

                continue;
            }
            if (! $node instanceof DOMElement) {
                continue;
            }
            $tag = $node->tagName;
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'svg', 'math', 'template', 'noscript'], true)) {
                continue;
            }
            if ($tag === 'br' || $tag === 'hr') {
                $html .= '<'.$tag.'>';

                continue;
            }
            $inner = self::children($node);
            if ($tag === 'a') {
                $href = trim($node->getAttribute('href'));
                $html .= self::safeLink($href)
                    ? '<a href="'.e($href).'" target="_blank" rel="noopener noreferrer">'.$inner.'</a>'
                    : $inner;
            } elseif (in_array($tag, self::TAGS, true)) {
                $html .= '<'.$tag.'>'.$inner.'</'.$tag.'>';
            } else {
                $html .= $inner;
            }
        }

        return $html;
    }
}
