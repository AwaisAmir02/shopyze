<?php

namespace App\Plugins\SeoTools;

use App\Plugins\Plugin;
use App\Plugins\StorePlugins;
use App\Services\Media\MediaLibrary;
use App\Services\Storefront\Seo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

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
        return 'Choose how your pages look in search results and when shared, redirect old addresses, find what to improve, and verify your store with Google and Bing.';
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
        return array_fill_keys(array_keys(self::VERIFICATION_TAGS), null) + ['share_image' => null];
    }

    public function rules(): array
    {
        return array_fill_keys(array_keys(self::VERIFICATION_TAGS), ['nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'])
            + ['share_image' => MediaLibrary::urlRules()];
    }

    public function messages(): array
    {
        return [
            'google_verification.*' => 'That is not a Google verification code. Copy the HTML tag from Search Console and paste it here.',
            'bing_verification.*' => 'That is not a Bing verification code. Copy the meta tag from Bing Webmaster Tools and paste it here.',
        ];
    }

    public function screens(): array
    {
        return [
            'client.plugins.seo-tools.search-appearance.index' => 'Search appearance',
            'client.plugins.seo-tools.redirects.index' => 'Redirects',
            'client.plugins.seo-tools.broken-links.index' => 'Broken links',
            'client.plugins.seo-tools.checkup.index' => 'Checkup',
        ];
    }

    public function seo(Seo $seo, ?Model $subject): void
    {
        $seo->defaultImage(app(StorePlugins::class)->settings($this)['share_image']);

        if (! $subject) {
            return;
        }

        $meta = app(SearchAppearance::class)->for($subject);
        if (SearchAppearance::hasText($meta->subject_type)) {
            // The homepage's title is used as typed; the others end with the store's name.
            $meta->title && $seo->title($meta->title, isFull: $meta->subject_type === SearchAppearance::HOME);
            $meta->description && $seo->description($meta->description);
        }
        $meta->image && $seo->image($meta->image);
        $meta->noindex && $seo->noindex();
    }

    public function hidesFromSearch(Model $subject): bool
    {
        return app(SearchAppearance::class)->isHidden($subject);
    }

    /** Follow a redirect, or note the broken link. */
    public function notFound(Request $request): ?Response
    {
        $path = StorePath::ofRequest($request);
        if ($path === null) {
            return null;
        }
        if ($redirect = app(Redirects::class)->follow($request, $path)) {
            return $redirect;
        }
        app(BrokenLinks::class)->record($path);

        return null;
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
