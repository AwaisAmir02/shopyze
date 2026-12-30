<?php

namespace Tests\Feature\Regression;

use App\Models\Page;
use App\Models\Product;
use App\Models\StorefrontSection;
use App\Models\ThemeListing;
use App\Support\SetupGuide;
use Tests\Support\StoreTestCase;

/** The first steps of a new store: its look, and the list on the dashboard. */
class SetupGuideTest extends StoreTestCase
{
    private const LOGIN = ['email' => 'owner@acme.test', 'password' => 'password'];

    /** @return array<string, bool> title => done */
    private function steps(): array
    {
        return array_column(app(SetupGuide::class)->steps($this->tenant->fresh()) ?? [], 'done', 'title');
    }

    public function test_the_owner_chooses_a_look_the_first_time(): void
    {
        $this->post($this->url('admin/login'), self::LOGIN)->assertRedirect($this->url('admin/welcome'));
        $this->get($this->url('admin/welcome'))->assertOk()->assertSeeInOrder(['Classic', 'Start with this', 'Boutique', 'Start with this', 'Bold', 'Start with this', 'Skip for now']);
        $this->put($this->url('admin/welcome'), ['theme' => 'nope'])->assertNotFound();
        $this->put($this->url('admin/welcome'), ['theme' => 'boutique'])->assertRedirect($this->url('admin'))->assertSessionHas('success');
        $this->assertSame('boutique', $this->tenant->fresh()->theme);
        $this->shop('/')->assertSee('data-theme="boutique"', false);

        // Once.
        $this->asOwner()->get($this->url('admin/welcome'))->assertRedirect($this->url('admin'));
        auth('client')->logout();
        $this->post($this->url('admin/login'), self::LOGIN)->assertRedirect($this->url('admin'));
    }

    public function test_skipping_changes_nothing_and_does_not_ask_again(): void
    {
        $before = $this->tenant->fresh()->only(['theme', 'theme_settings', 'accent_color']);
        $this->asOwner()->put($this->url('admin/welcome'))->assertRedirect($this->url('admin'));
        $this->assertSame($before, $this->tenant->fresh()->only(array_keys($before)));
        $this->get($this->url('admin/welcome'))->assertRedirect($this->url('admin'));
    }

    public function test_themes_that_cost_something_are_not_offered(): void
    {
        ThemeListing::updateOrCreate(['product_key' => 'boutique'], ['price' => 100, 'is_for_sale' => true]);
        app()->forgetScopedInstances();
        $this->assertSame(['classic', 'bold', 'fresh'], array_keys(app(SetupGuide::class)->looks($this->tenant)));
        $this->asOwner()->put($this->url('admin/welcome'), ['theme' => 'boutique'])->assertNotFound();
    }

    public function test_staff_go_straight_to_the_dashboard(): void
    {
        $this->makeStaff();
        $this->post($this->url('admin/login'), ['email' => 'staff@acme.test', 'password' => 'password'])->assertRedirect($this->url('admin'));
        $this->get($this->url('admin'))->assertOk()->assertDontSee('Setup guide');
        $this->get($this->url('admin/welcome'))->assertForbidden();
        $this->put($this->url('admin/setup-guide'), ['hidden' => 1])->assertForbidden();
    }

    public function test_the_examples_of_a_new_store_are_not_steps_done(): void
    {
        $this->assertSame([false], array_values(array_unique($this->steps())));
        $this->travel(1)->days();
        $this->asOwner()->get($this->url('admin'))->assertOk()->assertSee('Setup guide')->assertSee('0 of 5 done')
            ->assertSee('href="' . $this->url('admin/products/create') . '"', false)->assertSee('Dismiss');
    }

    public function test_each_step_is_ticked_by_doing_it(): void
    {
        $this->travel(1)->hours();
        $done = fn () => array_keys(array_filter($this->steps()));

        Product::create(['name' => 'Mine', 'slug' => 'mine', 'price' => 10, 'status' => 'active']);
        $this->assertSame(['Add your first product'], $done());

        $this->asOwner()->put($this->url('admin/settings/shipping'), ['rows' => [['name' => 'Courier', 'cost' => 250, 'estimated_days' => '2 days']]])->assertSessionHasNoErrors();
        $this->assertContains('Set your delivery and tax', $done());

        $this->tenant->update(['accent_color' => '#0f766e']);
        $this->assertContains('Make your store look like yours', $done());

        $this->assertNotContains('Write a page', $done());
        $page = Page::create(['title' => 'Our workshop', 'slug' => 'workshop', 'status' => 'published']);
        $this->assertContains('Write a page', $done());
        $page->delete();
        $this->assertNotContains('Write a page', $done());
        StorefrontSection::whereNotNull('page_id')->first()->update(['config' => ['html' => 'About me']]);
        $this->assertContains('Write a page', $done());
        $this->asOwner()->get($this->url('admin'))->assertSee('4 of 5 done');

        // The last one: the list has done its work.
        $this->tenant->forceFill(['payment_keys' => ['environment' => 'sandbox', 'api_key' => 'a', 'secret_key' => 'b', 'webhook_secret' => 'c']])->save();
        $this->assertSame([], $this->steps());
        $this->get($this->url('admin'))->assertOk()->assertDontSee('data-setup-guide', false);
    }

    public function test_the_list_can_be_dismissed_and_brought_back(): void
    {
        $this->asOwner()->put($this->url('admin/setup-guide'), ['hidden' => 1])->assertRedirect($this->url('admin'));
        $this->get($this->url('admin'))->assertDontSee('data-setup-guide', false)->assertSee('Show the setup guide');
        $this->put($this->url('admin/setup-guide'), ['hidden' => 0]);
        $this->get($this->url('admin'))->assertSee('data-setup-guide', false)->assertDontSee('Show the setup guide');
    }
}
