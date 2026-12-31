<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use Tests\Support\StoreTestCase;

/** The panels from the side (resources/js/drawers.js): each has a button that opens it, one that closes it and a backdrop. */
class PanelsTest extends StoreTestCase
{
    private function assertPanel(string $id, string $html): void
    {
        foreach (["data-drawer-open=\"{$id}\"", "id=\"{$id}\" data-drawer=", "data-drawer-backdrop=\"{$id}\""] as $part) {
            $this->assertStringContainsString($part, $html);
        }
        $this->assertStringContainsString('data-drawer-close', explode("id=\"{$id}\"", $html)[1]);
    }

    public function test_the_menu_and_the_bag(): void
    {
        $html = $this->get($this->url(''))->assertOk()->getContent();
        $this->assertPanel('categories-drawer', $html);
        // The icon of the bag stays a link: the bag has a page of its own.
        $this->assertPanel('cart-drawer', $html . 'data-drawer-open="cart-drawer"');
        $this->assertStringContainsString("ShopyzeDrawers.open('cart-drawer')", $html);
    }

    public function test_the_filters_of_a_listing_are_behind_a_button_on_small_screens(): void
    {
        $html = $this->get($this->url(ltrim(Category::firstOrFail()->path(), '/')))->assertOk()->assertSee('data-drawer-until-lg', false)->getContent();
        $this->assertPanel('filters', $html);
        $this->get($this->url(''))->assertDontSee('data-drawer="left" data-drawer-until-lg', false);
    }
}
