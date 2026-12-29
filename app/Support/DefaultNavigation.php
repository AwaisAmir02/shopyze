<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Tenant;

/**
 * A store's first header menu, reproducing what the old hardcoded header
 * showed: "All Products", then every top-level category (by name), each
 * with its direct sub-categories as a dropdown.
 *
 * After this, the menu is entirely the owner's: categories created later are
 * NOT added automatically.
 *
 * Used by TenantProvisioner (new stores), the database seeders, and
 * `php artisan nav:seed-defaults` (backfill). Idempotent: a store that
 * already has a header menu, even an empty one the owner cleared, is left
 * untouched.
 */
class DefaultNavigation
{
    /** Create the store's header menu if it has none; returns the number of items created. */
    public static function seed(Tenant $tenant): int
    {
        if (Menu::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('location', Menu::LOCATION_HEADER)->exists()) {
            return 0;
        }

        $menu = Menu::create([
            'tenant_id' => $tenant->id,
            'location' => Menu::LOCATION_HEADER,
            'name' => Menu::LOCATIONS[Menu::LOCATION_HEADER],
        ]);

        $item = fn (array $attrs) => MenuItem::create($attrs + ['tenant_id' => $tenant->id, 'menu_id' => $menu->id]);
        $count = 0;
        $order = 0;

        $item(['type' => MenuItem::TYPE_URL, 'label' => 'All Products', 'url' => '/', 'sort_order' => $order++]);
        $count++;

        // Same query and order the old header used (name, then id for ties).
        $categories = Category::withoutGlobalScopes()->where('tenant_id', $tenant->id);

        foreach ((clone $categories)->whereNull('parent_id')->orderBy('name')->orderBy('id')->get() as $top) {
            $parent = $item(['type' => MenuItem::TYPE_CATEGORY, 'category_id' => $top->id, 'sort_order' => $order++]);
            $count++;

            foreach ((clone $categories)->where('parent_id', $top->id)->orderBy('id')->get() as $i => $child) {
                $item(['type' => MenuItem::TYPE_CATEGORY, 'category_id' => $child->id, 'parent_id' => $parent->id, 'sort_order' => $i]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Fill a store's empty footer menu with the columns the footer shows
     * without one, for the owner to change. Returns whether it was empty.
     */
    public static function seedFooter(Menu $menu): bool
    {
        if ($menu->items()->exists()) {
            return false;
        }

        $scope = ['tenant_id' => $menu->tenant_id, 'menu_id' => $menu->id];
        $categories = Category::whereNull('parent_id')->orderBy('name')->get()
            ->map(fn ($category) => ['type' => MenuItem::TYPE_CATEGORY, 'category_id' => $category->id])->all();
        $pages = Page::published()->get()->keyBy('slug');
        $page = fn (string $slug, string $label) => ($found = $pages->get($slug))
            ? ['type' => MenuItem::TYPE_PAGE, 'page_id' => $found->id, 'label' => $label] : null;

        $columns = [
            'Shop' => $categories ?: [['type' => MenuItem::TYPE_URL, 'label' => 'All Products', 'url' => '/']],
            'Customer Service' => [
                ['type' => MenuItem::TYPE_URL, 'label' => 'Track Your Order', 'url' => '/account'],
                $page('returns', 'Returns & Refunds Policy'),
                $page('faq', 'Frequently Asked Questions'),
            ],
            'Company' => [$page('about', 'About Us'), $page('privacy', 'Privacy Policy'), $page('terms', 'Terms & Conditions')],
        ];

        $order = 0;
        foreach (array_filter(array_map(fn ($links) => array_values(array_filter($links)), $columns)) as $heading => $links) {
            $parent = MenuItem::create($scope + ['type' => MenuItem::TYPE_HEADING, 'label' => $heading, 'sort_order' => $order++]);
            foreach ($links as $i => $link) {
                MenuItem::create($scope + $link + ['parent_id' => $parent->id, 'sort_order' => $i]);
            }
        }

        return true;
    }
}
