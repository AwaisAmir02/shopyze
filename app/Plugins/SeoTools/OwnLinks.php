<?php

namespace App\Plugins\SeoTools;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\SeoRedirect;
use App\Support\TenantUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The links in the current store's own menu, page sections and posts that
 * lead to its own pages. Links to other websites are not checked: that would
 * mean opening them.
 */
class OwnLinks
{
    /** @var array<string, bool> path => whether it opens */
    private array $checked = [];

    /** @return list<array{name: string, note: string, url: string}> links that lead nowhere (see Checkup) */
    public function broken(): array
    {
        $broken = [];
        foreach ($this->all() as [$place, $link, $editUrl]) {
            $path = $this->ownPath($link);
            if ($path !== null && ! $this->opens($path)) {
                $broken["{$place}|{$path}|{$editUrl}"] = ['name' => $place, 'note' => $path, 'url' => $editUrl];
            }
        }

        return array_values($broken);
    }

    /** @return iterable<array{0: string, 1: string, 2: string}> [where it is, link, where to fix it] */
    private function all(): iterable
    {
        foreach (MenuItem::where('type', MenuItem::TYPE_URL)->orderBy('sort_order')->get() as $item) {
            yield ["Menu: {$item->displayLabel()}", (string) $item->url, route('client.navigation.edit', $item)];
        }
        foreach (Checkup::liveSections() as $section) {
            foreach ($this->inConfig($section->config ?? []) as $link) {
                yield [Checkup::placeOf($section), $link, Checkup::builderUrl($section)];
            }
        }
        foreach (Post::published()->orderBy('title')->lazy(100) as $post) {
            foreach ($this->inHtml((string) $post->body) as $link) {
                yield ["Blog post: {$post->title}", $link, route('client.posts.edit', $post)];
            }
        }
    }

    /** Links in a section's config: its link fields and its rich text, at any depth. Images are not links. */
    private function inConfig(array $config): iterable
    {
        foreach ($config as $key => $value) {
            if (is_array($value)) {
                yield from $this->inConfig($value);
            } elseif (is_string($value) && $key === 'html') {
                yield from $this->inHtml($value);
            } elseif (is_string($value) && preg_match('/(^|_)(url|link)$/', (string) $key) && ! str_ends_with((string) $key, 'image_url')) {
                yield $value;
            }
        }
    }

    private function inHtml(string $html): array
    {
        preg_match_all('/<a\b[^>]*\shref="([^"]*)"/i', $html, $matches);

        return array_map(fn ($href) => html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $matches[1]);
    }

    /** The path of a link to the store itself; null for any other link. */
    private function ownPath(string $link): ?string
    {
        return StorePath::normalize(StorePath::fromInput($link, app('tenant')));
    }

    /** Whether a shopper gets a page there, or is redirected to another. */
    private function opens(string $path): bool
    {
        return $this->checked[$path] ??= $this->hasPage($path)
            || (! str_contains($path, '..') && is_file(public_path(ltrim($path, '/'))))
            || SeoRedirect::where('from_path', $path)->exists();
    }

    private function hasPage(string $path): bool
    {
        $address = TenantUrl::canonical(app('tenant'), implode('/', array_map(rawurlencode(...), explode('/', $path))));
        try {
            $route = Route::getRoutes()->match(Request::create($address));
        } catch (HttpException) {
            return false;
        }

        return match ($route->getName()) {
            'storefront.catalog.show' => Product::where('slug', $route->parameter('slug'))->where('status', 'active')->exists(),
            'storefront.catalog.category' => Category::where('slug', $route->parameter('slug'))->exists(),
            'storefront.page' => Page::published()->where('slug', $route->parameter('page'))->exists(),
            'storefront.blog.show' => Post::published()->where('slug', $route->parameter('post'))->exists(),
            default => true,
        };
    }
}
