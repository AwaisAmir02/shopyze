<?php

namespace App\Plugins\SeoTools;

use App\Plugins\Plugin;

/**
 * Extra tools for search engines. The basics (titles, descriptions, sitemap,
 * structured data) are not here: every store has them, see Storefront\Seo.
 */
class SeoToolsPlugin extends Plugin
{
    /** Setting => the name of the <meta> tag that carries it. */
    public const VERIFICATION_TAGS = [
        'google_verification' => 'google-site-verification',
        'bing_verification' => 'msvalidate.01',
    ];

    public function key(): string
    {
        return 'seo-tools';
    }

    public function name(): string
    {
        return 'SEO Tools';
    }

    public function description(): string
    {
        return 'Show Google Search Console and Bing Webmaster Tools that this store is yours.';
    }

    public function settingsView(): ?string
    {
        return 'plugins.seo-tools.settings';
    }

    public function headView(): ?string
    {
        return 'plugins.seo-tools.head';
    }

    public function defaults(): array
    {
        return array_fill_keys(array_keys(self::VERIFICATION_TAGS), null);
    }

    public function rules(): array
    {
        return array_fill_keys(array_keys(self::VERIFICATION_TAGS), ['nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9_\-+\/=]+$/']);
    }

    public function messages(): array
    {
        return [
            'google_verification.*' => 'That is not a Google verification code. Copy the HTML tag from Search Console and paste it here.',
            'bing_verification.*' => 'That is not a Bing verification code. Copy the meta tag from Bing Webmaster Tools and paste it here.',
        ];
    }

    /** Google and Bing hand out a whole <meta> tag: keep just the code in it. */
    public function prepare(array $input): array
    {
        foreach (self::VERIFICATION_TAGS as $setting => $name) {
            $value = $input[$setting] ?? null;
            if (is_string($value)
                && preg_match('/\bname\s*=\s*["\']' . preg_quote($name, '/') . '["\']/i', $value)
                && preg_match('/\bcontent\s*=\s*["\']([^"\']*)["\']/i', $value, $match)) {
                $input[$setting] = trim($match[1]);
            }
        }

        return $input;
    }
}
