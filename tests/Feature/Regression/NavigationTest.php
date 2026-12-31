<?php

namespace Tests\Feature\Regression;

use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\Storefront\NavigationMenu;
use Tests\Support\StoreTestCase;

class NavigationTest extends StoreTestCase
{
    private function add(array $data)
    {
        return $this->asOwner()->post($this->url('admin/navigation/items'), $data);
    }

    /** The home page as a new request: menus are resolved once per request. */
    private function freshHome()
    {
        $this->app->forgetScopedInstances();

        return $this->shop('/');
    }

    public function test_items_show_in_the_header_and_nest_three_levels(): void
    {
        $page = Page::where('slug', 'about')->first();
        $this->add(['type' => 'page', 'page_id' => $page->id, 'label' => 'Our Story'])->assertSessionHasNoErrors();
        $parent = MenuItem::latest('id')->first();
        $this->add(['type' => 'url', 'label' => 'Nested Link', 'url' => '/cart', 'parent_id' => $parent->id])->assertSessionHasNoErrors();
        $child = MenuItem::latest('id')->first();
        $this->add(['type' => 'url', 'label' => 'Third Level', 'url' => '/cart', 'parent_id' => $child->id])->assertSessionHasNoErrors();
        $third = MenuItem::latest('id')->first();
        $this->add(['type' => 'url', 'label' => 'Too deep', 'url' => '/cart', 'parent_id' => $third->id])->assertSessionHasErrors('parent_id');
        $this->shop('/')->assertSeeInOrder(['Our Story', 'Nested Link', 'Third Level']);

        // What is below an item counts, and nothing goes under itself or its own items.
        $this->add(['type' => 'url', 'label' => 'Other', 'url' => '/cart'])->assertSessionHasNoErrors();
        $other = MenuItem::latest('id')->first();
        $move = fn ($item, $to) => $this->asOwner()->patch($this->url("admin/navigation/items/{$item->id}/parent"), ['parent_id' => $to?->id]);
        $move($parent, $other)->assertSessionHasErrors('parent_id');
        $move($parent, $parent)->assertSessionHasErrors('parent_id');
        $move($child, $third)->assertSessionHasErrors('parent_id');
        $move($child, $other)->assertSessionHasNoErrors();
        $this->assertSame($other->id, $child->fresh()->parent_id);
        $move($child, $parent)->assertSessionHasNoErrors();
        $this->asOwner()->get($this->url('admin/navigation'))->assertOk()->assertSee('Third Level');
        $this->asOwner()->get($this->url("admin/navigation/items/{$child->id}/edit"))->assertOk();

        $this->asOwner()->delete($this->url("admin/navigation/items/{$parent->id}"));
        $this->assertNull(MenuItem::find($child->id));
        $this->assertNull(MenuItem::find($third->id));
    }

    public function test_a_category_can_show_its_subcategories_by_itself(): void
    {
        $lights = Category::create(['name' => 'Zed Lights']);
        $flasher = Category::create(['name' => 'Flasher Lights', 'parent_id' => $lights->id, 'nav_badge' => 'NEW']);
        $deep = Category::create(['name' => 'Tiny Flashers', 'parent_id' => $flasher->id]);
        Category::create(['name' => 'Fourth Level', 'parent_id' => $deep->id]);
        $menu = function () {
            $this->freshHome();

            return collect(app(NavigationMenu::class)->items())->firstWhere('label', 'Zed Lights');
        };

        $this->add(['type' => 'category', 'category_id' => $lights->id, 'show_subcategories' => 0])->assertSessionHasNoErrors();
        $item = MenuItem::latest('id')->first();
        $this->assertSame([], $menu()['children']);

        $edit = fn (array $data) => $this->asOwner()->put($this->url("admin/navigation/items/{$item->id}"), $data + ['type' => 'category', 'category_id' => $lights->id])->assertSessionHasNoErrors();
        $edit(['show_subcategories' => 1]);
        $children = $menu()['children'];
        $this->assertSame([['Flasher Lights'], 'NEW', ['Tiny Flashers'], []], [array_column($children, 'label'), $children[0]['badge'], array_column($children[0]['children'], 'label'), $children[0]['children'][0]['children']]);
        $this->freshHome()->assertSee('data-nav-toggle', false)->assertSee($flasher->url(), false)->assertDontSee('Fourth Level');
        $this->asOwner()->get($this->url('admin/navigation'))->assertSee('+ 1 subcategory');

        // A new one is there at once; one that the owner put there stays first, and once.
        Category::create(['name' => 'Beacons', 'parent_id' => $lights->id]);
        $this->add(['type' => 'category', 'category_id' => $flasher->id, 'label' => 'Our flashers', 'parent_id' => $item->id])->assertSessionHasNoErrors();
        $this->assertSame(['Our flashers', 'Beacons'], array_column($menu()['children'], 'label'));

        // Only for categories
        $edit(['type' => 'url', 'label' => 'Zed Lights', 'url' => '/cart', 'show_subcategories' => 1]);
        $this->assertFalse($item->fresh()->show_subcategories);
    }

    public function test_the_footer_has_its_own_menu(): void
    {
        $this->freshHome()->assertSee('Customer Service')->assertSee('Track Your Order');
        $this->asOwner()->get($this->url('admin/navigation?menu=footer'))->assertOk()->assertSee('Start from the standard links');
        $this->asOwner()->get($this->url('admin/navigation?menu=sidebar'))->assertNotFound();
        $header = MenuItem::count();

        // The standard links, as items: the shop shows the same links.
        $this->asOwner()->post($this->url('admin/navigation/footer-defaults'))->assertRedirect($this->url('admin/navigation?menu=footer'));
        $this->assertGreaterThan($header + 5, $filled = MenuItem::count());
        $this->freshHome()->assertSee('Customer Service')->assertSee('Track Your Order')->assertSee('Returns &amp; Refunds Policy', false);
        $this->asOwner()->post($this->url('admin/navigation/footer-defaults'))->assertSessionHas('error');
        $this->assertSame($filled, MenuItem::count());

        // The owner's own: a heading shows with its links only, a header item is no parent here.
        $menu = Menu::forLocation(Menu::LOCATION_FOOTER);
        $menu->items()->reorder()->delete();
        $this->add(['menu' => 'footer', 'type' => 'heading'])->assertSessionHasErrors('label');
        $this->add(['menu' => 'footer', 'type' => 'heading', 'label' => 'Our Help'])->assertSessionHasNoErrors();
        $heading = $menu->items()->first();
        $this->freshHome()->assertDontSee('Our Help')->assertSee('Customer Service');
        $this->add(['menu' => 'footer', 'type' => 'url', 'label' => 'Size Guide', 'url' => '/pages/faq', 'parent_id' => $heading->id])->assertSessionHasNoErrors();
        $this->add(['menu' => 'footer', 'type' => 'url', 'label' => 'Loose Link', 'url' => '/blog'])->assertSessionHasNoErrors();
        $this->freshHome()->assertSeeInOrder(['Our Help', 'Size Guide', 'Quick Links', 'Loose Link'])->assertDontSee('Customer Service');
        $this->add(['type' => 'url', 'label' => 'X', 'url' => '/cart', 'parent_id' => $heading->id])->assertSessionHasErrors('parent_id');
        $this->asOwner()->postJson($this->url('admin/navigation/reorder'), ['order' => [$heading->id]])->assertStatus(422);
        $this->asOwner()->postJson($this->url('admin/navigation/reorder'), ['menu' => 'footer', 'order' => [$heading->id]])->assertOk();
    }

    public function test_custom_link_rules(): void
    {
        $this->add(['type' => 'url', 'label' => 'Bad', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $this->add(['type' => 'url', 'label' => 'Bad', 'url' => '//evil.test'])->assertSessionHasErrors('url');
        $this->add(['type' => 'url', 'url' => '/cart'])->assertSessionHasErrors('label');
    }

    public function test_reorder_one_level(): void
    {
        $menu = Menu::forLocation(Menu::LOCATION_HEADER);
        $ids = MenuItem::where('menu_id', $menu->id)->whereNull('parent_id')->orderBy('sort_order')->pluck('id')->all();
        $this->assertGreaterThan(1, count($ids));
        $this->asOwner()->postJson($this->url('admin/navigation/reorder'), ['order' => array_reverse($ids)])->assertOk();
        $this->assertSame(array_reverse($ids), MenuItem::where('menu_id', $menu->id)->whereNull('parent_id')->orderBy('sort_order')->pluck('id')->all());
        $child = MenuItem::whereNotNull('parent_id')->first();
        $this->asOwner()->postJson($this->url('admin/navigation/reorder'), ['order' => [...$ids, $child->id]])->assertStatus(422);
        $this->asOwner()->get($this->url('admin/navigation'))->assertOk();
    }
}
