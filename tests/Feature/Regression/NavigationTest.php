<?php

namespace Tests\Feature\Regression;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Tests\Support\StoreTestCase;

class NavigationTest extends StoreTestCase
{
    private function add(array $data)
    {
        return $this->asOwner()->post($this->url('admin/navigation/items'), $data);
    }

    public function test_items_show_in_the_header_and_nest_once(): void
    {
        $page = Page::where('slug', 'about')->first();
        $this->add(['type' => 'page', 'page_id' => $page->id, 'label' => 'Our Story'])->assertSessionHasNoErrors();
        $parent = MenuItem::latest('id')->first();
        $this->add(['type' => 'url', 'label' => 'Nested Link', 'url' => '/cart', 'parent_id' => $parent->id])->assertSessionHasNoErrors();
        $child = MenuItem::latest('id')->first();
        $this->add(['type' => 'url', 'label' => 'Too deep', 'url' => '/cart', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
        $this->shop('/')->assertSee('Our Story')->assertSee('Nested Link');

        $this->asOwner()->delete($this->url("admin/navigation/items/{$parent->id}"));
        $this->assertNull(MenuItem::find($child->id));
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
