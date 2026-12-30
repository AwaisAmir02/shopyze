<?php

namespace Tests\Feature\Regression;

use Tests\Support\StoreTestCase;

class ClientLayoutTest extends StoreTestCase
{
    /** On a phone the open menu filled the screen and left the page no height. */
    public function test_the_menu_starts_closed_on_small_screens(): void
    {
        $this->asOwner()->get($this->url('admin/products'))->assertOk()
            ->assertSee('aria-expanded="false" aria-controls="client-menu"', false)
            ->assertSee('<div id="client-menu" class="hidden group-data-open:flex md:flex', false);
    }

    public function test_the_open_menu_leaves_part_of_a_small_screen_to_the_page(): void
    {
        $this->asOwner()->get($this->url('admin/products'))->assertOk()
            ->assertSee('shrink-0 max-h-3/4 md:max-h-none">', false)
            ->assertDontSee('data-open:h-full', false);
    }

    public function test_the_menu_is_grouped_and_marks_the_current_screen(): void
    {
        $this->asOwner()->get($this->url('admin/products'))->assertOk()
            ->assertSeeInOrder(['Dashboard', 'aria-label="Catalog"', 'Products', 'Categories', 'aria-label="Sales"', 'Orders', 'Customers', 'Coupons',
                'aria-label="Content"', 'Pages', 'Blog', 'Navigation', 'Media Library', 'aria-label="Store"', 'Appearance', 'Plugins', 'Store Settings', 'Billing / Plans', 'Support'], false)
            ->assertSee('href="' . $this->url('admin/products') . '"  aria-current="page"', false);
    }

    /** The filter itself is in resources/js/client-menu.js; it finds these. */
    public function test_the_menu_has_a_search_box(): void
    {
        $this->asOwner()->get($this->url('admin/products'))->assertOk()
            ->assertSeeInOrder(['data-menu-filter aria-label="Search the menu" aria-controls="client-menu-items"', '<nav id="client-menu-items"', 'overflow-y-auto [scrollbar-width:none]', 'data-menu-empty role="status"', '</nav>', 'nav.showCurrent();', '</aside>'], false);
    }

    public function test_staff_see_no_owner_only_screens_in_the_menu(): void
    {
        $page = $this->actingAs($this->makeStaff(), 'client')->get($this->url('admin/products'))->assertOk()->assertSee('Media Library')->assertSee('Store Settings');
        foreach (['pages', 'navigation', 'appearance', 'plugins', 'billing'] as $path) {
            $page->assertDontSee('href="' . $this->url("admin/{$path}") . '"', false);
        }
    }

    /** Our look belongs to the admin: a store page never loads it. */
    public function test_the_portal_styles_stay_out_of_the_storefront(): void
    {
        $this->assertStringContainsString('portal.css', file_get_contents(resource_path('views/layouts/client.blade.php')));
        foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views/storefront')) as $file) {
            $this->assertStringNotContainsString('portal.css', $file->getContents());
        }
        $this->assertStringNotContainsString('portal.css', file_get_contents(resource_path('views/layouts/storefront.blade.php')));
    }
}
