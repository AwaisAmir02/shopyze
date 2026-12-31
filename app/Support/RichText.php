<?php

namespace App\Support;

use App\Services\Media\MediaLibrary;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanitizes merchant-written rich text (the Trix editor in text_block
 * sections) down to an allow-list of formatting tags before it is stored,
 * and again before it is rendered, so content saved by any path is safe
 * to output unescaped on customer-facing pages.
 *
 * Kept: paragraphs/line breaks, bold/italic/underline/strike, headings,
 * lists, quotes, code, links (http, https, mailto, tel or relative only),
 * and images from this store's own media library (see filterImages()).
 * Everything else, including <script>, <style>, <iframe>, forms, inline
 * event handlers (onerror=, onclick=...), style= and javascript: URLs, is
 * removed.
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

        return trim(self::filterImages($clean));
    }

    /**
     * Stored HTML as the Trix editor needs it: Trix only knows <h1> and turns
     * any other heading into plain text. sanitize() makes it <h2> again.
     */
    public static function forEditor(?string $html): string
    {
        return preg_replace('#<(/?)h[2-4]>#', '<$1h1>', (string) $html);
    }

    /**
     * Keep an <img> only if its src is a same-origin path inside the current
     * store's uploads (/storage/uploads/{store id}/...), which is where the
     * media library puts files. External URLs, data: URIs, other stores'
     * files and anything else are dropped, as is every image when no store
     * is bound. Each kept tag is rebuilt from src, alt, width and height.
     * The sanitizer has already normalised the markup, so its attributes are
     * double-quoted and escaped.
     */
    private static function filterImages(string $html): string
    {
        // Trix writes an empty caption for every attachment.
        $html = preg_replace('#<figcaption>\s*</figcaption>#', '', $html);

        if (! str_contains($html, '<img')) {
            return $html;
        }

        $tenantId = app()->bound('tenant') ? app('tenant')->id : null;

        $html = preg_replace_callback('/<img\b[^>]*>/i', function ($m) use ($tenantId) {
            preg_match_all('/\s([a-z]+)="([^"]*)"/i', $m[0], $pairs, PREG_SET_ORDER);
            $attrs = [];
            foreach ($pairs as [, $name, $value]) {
                $attrs[strtolower($name)] ??= html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            $src = $attrs['src'] ?? '';
            if ($tenantId === null || ! MediaLibrary::isOwnUploadPath($src, $tenantId)) {
                return '';
            }

            $out = '<img src="' . e($src) . '" alt="' . e($attrs['alt'] ?? '') . '"';
            foreach (['width', 'height'] as $dim) {
                if (isset($attrs[$dim]) && preg_match('/^[1-9][0-9]{0,4}$/', $attrs[$dim])) {
                    $out .= " {$dim}=\"{$attrs[$dim]}\"";
                }
            }

            return $out . ' />';
        }, $html);

        // A figure whose image was dropped is left empty: remove it.
        return preg_replace('#<figure>\s*</figure>#', '', $html);
    }

    /**
     * Visible text of rich-text HTML on one line, for meta descriptions and
     * excerpts. Block ends become spaces so words don't run together.
     */
    public static function plainText(?string $html, ?int $limit = null): string
    {
        $text = str_replace(['<br>', '<br />', '</div>', '</p>', '</li>', '</h1>', '</h2>', '</h3>', '</h4>', '</blockquote>', '</figcaption>'], ' ', (string) $html);
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $limit ? \Illuminate\Support\Str::limit($text, $limit) : $text;
    }

    /**
     * Rich text of what may be plain text, such as a cell of a CSV file: its
     * line breaks stay and its < and & are signs, not HTML. Text that has HTML
     * tags is taken as HTML.
     */
    public static function fromText(?string $text): string
    {
        $text = trim((string) $text);
        $isHtml = preg_match('#</?(?:p|div|br|h[1-6]|ul|ol|li|strong|b|em|i|u|a|span|table|blockquote)(?:\s[^<>]*)?/?>#i', $text);

        return self::sanitize($isHtml ? $text : preg_replace('/\R/u', '<br>', e($text)));
    }

    /** Visible text of rich-text HTML with its lines, for a CSV file. */
    public static function toLines(?string $html): string
    {
        // Between two blocks is one line break, however many tags end and begin there.
        $text = preg_replace(['#\s*\R\s*#u', '#</?(?:ul|ol|li|h[1-4]|blockquote|pre|div|p)>#', '#<br ?/?>#'], [' ', "\u{1}$0", "\n"], (string) $html);
        $text = preg_replace(["#\u{1}<li>#", "#\u{1}<[^>]*>#", "#\u{1}+#"], ["\u{1}- ", "\u{1}", "\n"], $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace(['/[^\S\n]+\n/u', '/\n{3,}/'], ["\n", "\n\n"], $text));
    }

    /**
     * True when the HTML shows nothing: no text and no image (e.g. Trix's
     * empty "<div><br></div>"). Pass sanitized HTML where it matters, since
     * sanitizing drops images that aren't from this store's library.
     */
    public static function isBlank(?string $html): bool
    {
        if (preg_match('/<img\b/i', (string) $html)) {
            return false;
        }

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
            // Images: only relative src survives here (no media schemes are
            // allowed); filterImages() then limits it to this store's uploads.
            ->allowRelativeMedias()
            ->allowElement('img', ['src', 'alt', 'width', 'height'])
            ->allowElement('figure')
            ->allowElement('figcaption')
            ->withMaxInputLength(self::MAX_LENGTH);

        foreach (['div', 'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'h1', 'h2', 'h3', 'h4',
                  'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'hr'] as $tag) {
            $config = $config->allowElement($tag);
        }

        // Unknown wrappers keep their text; dangerous containers go entirely.
        foreach (['span', 'font', 'section', 'article', 'header', 'footer'] as $tag) {
            $config = $config->blockElement($tag);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
