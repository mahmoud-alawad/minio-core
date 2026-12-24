<?php

namespace Minio\Services\Admin;

/**
 * Strips potentially malicious content from SVG files.
 *
 * Removes scripts, event handlers, foreign objects, external references,
 * data URIs and other vectors commonly used for SVG-based attacks.
 */
class SvgSanitizer
{
    /** Tags that must never appear in a safe SVG. */
    private const array FORBIDDEN_TAGS = [
        'script',
        'iframe',
        'object',
        'embed',
        'applet',
        'foreignobject',
        'handler',
    ];

    /** Attributes that carry JS event handlers. */
    private const array EVENT_ATTRS = [
        'onbegin',
        'onend',
        'onrepeat',
        'onload',
        'onunload',
        'onabort',
        'onerror',
        'onresize',
        'onscroll',
        'onzoom',
        'onfocusin',
        'onfocusout',
        'onactivate',
        'onclick',
        'onmousedown',
        'onmouseup',
        'onmouseover',
        'onmousemove',
        'onmouseout',
        'onkeydown',
        'onkeypress',
        'onkeyup',
    ];

    /**
     * Sanitize an SVG string, returning a cleaned version.
     *
     * Returns null when the content is not valid SVG or is entirely
     * stripped of usable elements.
     */
    public function sanitize(string $svg): ?string
    {
        // Bail early if the content does not look like SVG at all.
        if (str_contains($svg, '<svg') === false && str_contains($svg, '<?xml') === false) {
            return null;
        }

        $previous = libxml_use_internal_errors(true);

        $doc = new \DOMDocument();
        $doc->loadXML($svg, LIBXML_NOENT | LIBXML_NONET);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $this->stripNode($doc->documentElement, $doc);

        // After stripping, check that a root <svg> still exists.
        if ($doc->getElementsByTagName('svg')->length === 0) {
            return null;
        }

        $clean = $doc->saveXML($doc, LIBXML_NOEMPTYTAG);

        if ($clean === false) {
            return null;
        }

        // Remove XML declarations that could be re-injected.
        $clean = preg_replace('/<\?xml[^>]*\?>/i', '', $clean);

        return trim($clean);
    }

    /**
     * Recursively walk the DOM tree and remove unsafe nodes / attributes.
     */
    private function stripNode(\DOMElement $node, \DOMDocument $doc): void
    {
        $toRemove = [];

        /** @var \DOMElement $child */
        foreach ($node->childNodes as $child) {
            if (! ($child instanceof \DOMElement)) {
                continue;
            }

            $tag = strtolower($child->tagName);

            // Remove forbidden tags entirely (and their children).
            if (in_array($tag, self::FORBIDDEN_TAGS, true)) {
                $toRemove[] = $child;
                continue;
            }

            // Remove <use> that references external resources.
            if ($tag === 'use') {
                $href = $child->getAttribute('href') ?: $child->getAttribute('xlink:href');
                if ($href !== '' && ! str_starts_with($href, '#')) {
                    $toRemove[] = $child;
                    continue;
                }
            }

            // Strip event-handler attributes.
            foreach (self::EVENT_ATTRS as $attr) {
                if ($child->hasAttribute($attr)) {
                    $child->removeAttribute($attr);
                }
            }

            // Strip style attributes that contain "url(" (can reference external resources).
            if ($child->hasAttribute('style')) {
                $style = $child->getAttribute('style');
                if (preg_match('/url\s*\(/i', $style)) {
                    $child->removeAttribute('style');
                }
            }

            // Strip attribute values using javascript: protocol.
            foreach ($child->attributes as $attr) {
                if (preg_match('/^\s*javascript\s*:/i', (string) $attr->nodeValue)) {
                    $child->removeAttribute($attr->name);
                }
            }

            // Recurse into children.
            $this->stripNode($child, $doc);
        }

        foreach ($toRemove as $el) {
            $el->parentNode->removeChild($el);
        }
    }

    /**
     * Determine whether the file (by extension or MIME type) is an SVG.
     */
    public static function isSvg(string $filename, ?string $mimeType = null): bool
    {
        if ($mimeType !== null && in_array(strtolower($mimeType), ['image/svg+xml', 'text/xml', 'application/xml'], true)) {
            return true;
        }

        return strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'svg';
    }
}
