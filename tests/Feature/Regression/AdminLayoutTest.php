<?php

namespace Tests\Feature\Regression;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLayoutTest extends TestCase
{
    use RefreshDatabase;

    /** On a phone the open menu filled the screen and left the page no height. */
    public function test_the_menu_starts_closed_on_small_screens(): void
    {
        $this->withoutVite();
        $admin = Admin::create(['name' => 'Super', 'email' => 'super@example.test', 'password' => 'password']);

        foreach (['', '/tenants', '/plans', '/themes', '/plugins', '/sales', '/subscriptions', '/invoices', '/support'] as $path) {
            $this->actingAs($admin, 'admin')->get("http://localhost/admin{$path}")->assertOk()
                ->assertSee('aria-expanded="false" aria-controls="admin-menu"', false)
                ->assertSee('<div id="admin-menu" class="hidden group-data-open:flex md:flex', false);
        }
    }
}
