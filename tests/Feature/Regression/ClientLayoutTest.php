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
}
