<?php

namespace App\Services\Storefront;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;

/**
 * Resolves the current store's menus into links for the storefront layout:
 *
 *     [['label', 'url', 'badge', 'active', 'children' => [...]], ...]
 *
 * An item is skipped when its target can't be shown: a deleted page,
 * category, product or post, a draft page or post, or an inactive product. A skipped
 * item takes the items below it with it. A heading has no 'url' (null), and is
 * skipped when nothing below it can be shown. Labels come from the item, else
 * the target's current name. Category items show the category's nav badge.
 */
class NavigationMenu
{
    /** @var array<string, array> per-request cache */
    private array $resolved = [];

    public function items(string $location = Menu::LOCATION_HEADER): array
    {
        if (isset($this->resolved[$location])) {
            return $this->resolved[$location];
        }

        $menu = Menu::where('location', $location)->first();

        return $this->resolved[$location] = $menu
            ? array_values(array_filter($menu->tree()->map(fn ($item) => $this->resolve($item))->all()))
            : [];
    }

    private function resolve(MenuItem $item): ?array
    {
        $url = $this->url($item);
        $children = array_values(array_filter($item->children->map(fn ($child) => $this->resolve($child))->all()));

        if ($url === null && ($item->type !== MenuItem::TYPE_HEADING || ! $children)) {
            return null;
        }

        return [
            'label' => $item->displayLabel(),
            'url' => $url,
            'badge' => $item->type === MenuItem::TYPE_CATEGORY ? $item->category?->nav_badge : null,
            'active' => $url !== null && $this->isActive($item, $url),
            'children' => $children,
        ];
    }

    private function url(MenuItem $item): ?string
    {
        return match ($item->type) {
            MenuItem::TYPE_PAGE => $item->page && $item->page->status === Page::STATUS_PUBLISHED
                ? route('storefront.page', $item->page->slug) : null,
            MenuItem::TYPE_CATEGORY => $item->category
                ? $item->category->url() : null,
            MenuItem::TYPE_PRODUCT => $item->product && $item->product->status === 'active'
                ? route('storefront.catalog.show', $item->product->slug) : null,
            MenuItem::TYPE_POST => $item->post && $item->post->isPublished()
                ? route('storefront.blog.show', $item->post->slug) : null,
            // Site-relative links resolve against the host being browsed, so
            // they work on the subdomain and on custom domains alike.
            MenuItem::TYPE_URL => $item->url === null ? null
                : (str_starts_with($item->url, '/') ? url($item->url) : $item->url),
            default => null,
        };
    }

    private function isActive(MenuItem $item, string $url): bool
    {
        $request = request();

        if ($item->type === MenuItem::TYPE_CATEGORY) {
            // The category's page, also when filtered or paged (?sort=, ?page=).
            return $request->routeIs('storefront.catalog.category')
                && $request->route('slug') === $item->category?->slug;
        }

        return rtrim($url, '/') === rtrim($request->fullUrl(), '/');
    }
}
