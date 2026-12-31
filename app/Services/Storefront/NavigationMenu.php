<?php

namespace App\Services\Storefront;

use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Support\Collection;

/**
 * Resolves the current store's menus into links for the storefront layout:
 *
 *     [['label', 'url', 'badge', 'active', 'children' => [...]], ...]
 *
 * An item is skipped when its target can't be shown: a deleted page,
 * category, product or post, a draft page or post, or an inactive product. A skipped
 * item takes the items below it with it. A heading has no 'url' (null), and is
 * skipped when nothing below it can be shown. Labels come from the item, else
 * the target's current name. Category items show the category's nav badge, and
 * those with show_subcategories also what is under the category in the catalog,
 * after the items the owner put there and as deep as a menu goes.
 */
class NavigationMenu
{
    /** @var array<string, array> per-request cache */
    private array $resolved = [];

    /** The store's categories by the one they are under. */
    private ?Collection $categories = null;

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

    private function resolve(MenuItem $item, int $level = 1): ?array
    {
        $url = $this->url($item);
        $children = array_values(array_filter($item->children->map(fn ($child) => $this->resolve($child, $level + 1))->all()));
        if ($item->show_subcategories && $item->type === MenuItem::TYPE_CATEGORY && $item->category) {
            array_push($children, ...$this->subcategories($item->category, $level + 1, $item->children->pluck('category_id')->all()));
        }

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

    /** @param  list<?int>  $except  the ones that have an item of their own there */
    private function subcategories(Category $category, int $level, array $except = []): array
    {
        if ($level > Menu::MAX_DEPTH) {
            return [];
        }
        $this->categories ??= Category::orderBy('name')->orderBy('id')->get()->groupBy(fn ($one) => (int) $one->parent_id);

        return $this->categories->get($category->id, new Collection())->whereNotIn('id', $except)->map(fn ($one) => [
            'label' => $one->name,
            'url' => $one->url(),
            'badge' => $one->nav_badge,
            'active' => $this->isOnCategory($one),
            'children' => $this->subcategories($one, $level + 1),
        ])->values()->all();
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
        if ($item->type === MenuItem::TYPE_CATEGORY) {
            return $item->category && $this->isOnCategory($item->category);
        }

        return rtrim($url, '/') === rtrim(request()->fullUrl(), '/');
    }

    /** The category's page, also when filtered or paged (?sort=, ?page=). */
    private function isOnCategory(Category $category): bool
    {
        return request()->routeIs('storefront.catalog.category') && request()->route('slug') === $category->slug;
    }
}
