<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanitizes merchant-written rich text (the Trix editor in text_block
 * sections) down to an allow-list of formatting tags before it is stored,
 * and again before it is rendered, so content saved by any path is safe
 * to output unescaped on customer-facing pages.
 *
 * Kept: paragraphs/line breaks, bold/italic/underline/strike, headings,
 * lists, quotes, code, and links (http, https, mailto, tel or relative
 * only). Everything else, including <script>, <style>, <iframe>, <img>,
 * forms, inline event handlers (onerror=, onclick=...), style= and
 * javascript: URLs, is removed.
 */
class RichText
{
    public const MAX_LENGTH = 200_000;

    private static ?HtmlSanitizer $sanitizer = null;

    public static function sanitize(?string $html): string
    {
        $clean = self::sanitizer()->sanitize((string) $html);

        // Trix marks headings as <h1>; on a storefront page the page title
        // is the only <h1>, so demote content headings. Safe on sanitized
        // output: h1 carries no attributes here.
        $clean = str_replace(['<h1>', '</h1>'], ['<h2>', '</h2>'], $clean);

        return trim($clean);
    }

    /** True when the HTML has no visible text (e.g. Trix's empty "<div><br></div>"). */
    public static function isBlank(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags((string) $html)), " \t\n\r\0\x0B\u{00A0}") === '';
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig())
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowElement('a', ['href', 'title'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(self::MAX_LENGTH);

        foreach (['div', 'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'h1', 'h2', 'h3', 'h4',
                  'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'hr'] as $tag) {
            $config = $config->allowElement($tag);
        }

        // Unknown wrappers keep their text; dangerous containers go entirely.
        foreach (['span', 'font', 'section', 'article', 'header', 'footer', 'figure', 'figcaption'] as $tag) {
            $config = $config->blockElement($tag);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
