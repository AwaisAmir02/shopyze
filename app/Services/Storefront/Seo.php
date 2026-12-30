<?php

namespace App\Services\Storefront;

use App\Models\Tenant;
use App\Plugins\StorePlugins;
use App\Support\StoreLanguage;
use App\Support\TenantUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Per-request SEO data for the storefront <head>: title, description,
 * canonical URL, Open Graph / Twitter Card tags and JSON-LD. Controllers set
 * what they know; storefront/partials/seo-head.blade.php renders it, filling
 * gaps with defaults (the view's @section('title'), the store logo, the
 * current path). The store's plugins can then change it (Plugin::seo()).
 * Bound per request (app->scoped) in AppServiceProvider.
 *
 * Every URL emitted here is absolute on the store's canonical host
 * (TenantUrl::canonicalHost), never on whichever host served the request.
 */
class Seo
{
    /** Storefront routes that are private to a shopper or transactional: noindex. */
    public const NOINDEX_ROUTES = [
        'storefront.cart.*', 'storefront.checkout.*', 'storefront.account.*', 'storefront.wishlist.*',
        'storefront.track.find', 'storefront.review', 'storefront.login', 'storefront.register', 'storefront.password.*',
    ];

    private ?string $title = null;
    private bool $titleIsFull = false;
    private ?string $description = null;
    private ?string $image = null;
    private ?string $defaultImage = null;
    private ?Model $subject = null;
    private string $type = 'website';
    private ?string $canonicalPath = null;
    private bool $noindex = false;
    private array $schemas = [];
    private ?string $canonicalHost = null;

    public function title(?string $title, bool $isFull = false): static
    {
        $this->title = $title !== null && trim($title) !== '' ? trim($title) : null;
        $this->titleIsFull = $isFull;

        return $this;
    }

    public function description(?string $description): static
    {
        // Plain text in, escaped on output: callers strip HTML from rich
        // fields themselves, so text a merchant typed is kept as written.
        $text = trim(preg_replace('/\s+/u', ' ', (string) $description));
        $this->description = $text !== '' ? Str::limit($text, 300) : null;

        return $this;
    }

    /** A /storage/... path or an http(s) URL; anything else is ignored. */
    public function image(?string $pathOrUrl): static
    {
        $this->image = $this->absolute($pathOrUrl);

        return $this;
    }

    /** Used when the page has no image of its own, before the store logo. */
    public function defaultImage(?string $pathOrUrl): static
    {
        $this->defaultImage = $this->absolute($pathOrUrl);

        return $this;
    }

    /** The record this page is about (the store itself for the homepage), so plugins know which page it is. */
    public function subject(Model $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /** Path (and query) of this page's canonical URL, e.g. "/category/shoes?page=2". */
    public function canonical(string $path): static
    {
        $this->canonicalPath = '/' . ltrim($path, '/');

        return $this;
    }

    public function noindex(bool $noindex = true): static
    {
        $this->noindex = $noindex;

        return $this;
    }

    /** Add one JSON-LD object (its "@context" is added for you). */
    public function schema(array $schema): static
    {
        $this->schemas[] = ['@context' => 'https://schema.org'] + $schema;

        return $this;
    }

    /** BreadcrumbList from [name, path] pairs, outermost first. */
    public function breadcrumbs(array $trail): static
    {
        $items = [];
        foreach (array_values($trail) as $i => [$name, $path]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $this->url($path)];
        }

        return $this->schema(['@type' => 'BreadcrumbList', 'itemListElement' => $items]);
    }

    /** Absolute URL on the canonical host for a page, in the language of this one. */
    public function url(string $path = '/', ?string $language = null): string
    {
        return TenantUrl::toHost($this->canonicalHost(), StoreLanguage::path($path, $language));
    }

    /** The page in every language of the store: hreflang => URL. Empty when there is one. */
    public function alternates(string $path): array
    {
        return StoreLanguage::alternates($this->canonicalHost(), $path);
    }

    /** Absolute URL for an image: own /storage paths go on the canonical host; http(s) URLs pass through. */
    public function absolute(?string $pathOrUrl): ?string
    {
        $value = trim((string) $pathOrUrl);

        if ($value === '') {
            return null;
        }
        if (preg_match('#^https?://[^\s"\'<>]+$#i', $value)) {
            return $value;
        }
        if (str_starts_with($value, '/') && ! str_starts_with($value, '//') && ! preg_match('/[\s"\'<>]/', $value)) {
            return TenantUrl::toHost($this->canonicalHost(), $value);
        }

        return null;
    }

    /**
     * Everything the <head> needs. $fallbackTitle / $fallbackDescription come
     * from the view's @section('title') / @section('meta_description').
     */
    public function resolve(string $fallbackTitle = '', string $fallbackDescription = ''): array
    {
        $tenant = $this->tenant();
        $storeName = $tenant->name;

        foreach (app(StorePlugins::class)->on() as $plugin) {
            $plugin->seo($this, $this->subject);
        }

        $title = $this->title ?? (trim($fallbackTitle) !== '' ? trim($fallbackTitle) : __('Shop Online'));
        $fullTitle = $this->titleIsFull || $title === $storeName ? $title : "{$title} - {$storeName}";

        $description = $this->description;
        if ($description === null && trim($fallbackDescription) !== '') {
            $description = $this->description($fallbackDescription)->description;
        }

        $request = request();
        $path = $this->canonicalPath ?? '/' . ltrim($request->path(), '/');
        $canonical = $this->url($path);

        $noindex = $this->noindex || $request->routeIs(...self::NOINDEX_ROUTES);
        $image = $this->image ?? $this->defaultImage ?? $this->absolute($tenant->logo_path);

        return [
            'title' => $title,
            'full_title' => $fullTitle,
            'description' => $description,
            'canonical' => $canonical,
            'alternates' => $noindex ? [] : $this->alternates($path),
            'noindex' => $noindex,
            'site_name' => $storeName,
            'type' => $this->type,
            'image' => $image,
            'schemas' => $this->schemas,
        ];
    }

    /** JSON for a <script type="application/ld+json">: "<", ">" and "&" are escaped, so it can't close the tag. */
    public static function json(array $schema): string
    {
        return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRETTY_PRINT);
    }

    private function canonicalHost(): string
    {
        return $this->canonicalHost ??= TenantUrl::canonicalHost($this->tenant());
    }

    private function tenant(): Tenant
    {
        return app('tenant');
    }
}
