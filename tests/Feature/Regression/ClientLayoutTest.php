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
}
