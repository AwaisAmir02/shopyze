<?php

namespace Tests\Feature\Theme;

use App\Models\Product;
use App\Services\Theme\Theme;
use App\Services\Theme\ThemeRegistry;
use Tests\Support\StoreTestCase;

class ThemeScreenTest extends StoreTestCase
{
    private const MINE = [
        'primary_color' => '#111111', 'accent_color' => '#222222', 'button_color' => '#333333',
        'button_text_color' => '#eeeeee', 'background_color' => '#dddddd', 'text_color' => '#444444',
    ];

    private function use(string $theme)
    {
        return $this->asOwner()->put($this->url("admin/appearance/themes/{$theme}"));
    }

    private function colors(): array
    {
        return $this->tenant->fresh()->only(Theme::COLORS);
    }

    public function test_the_screen_lists_the_themes_and_is_linked_from_appearance(): void
    {
        $this->asOwner()->get($this->url('admin/appearance'))->assertSee($this->url('admin/appearance/themes'), false);
        $page = $this->asOwner()->get($this->url('admin/appearance/themes'))->assertOk()->assertSee('In use');
        foreach (app(ThemeRegistry::class)->all() as $key => $theme) {
            $page->assertSee("data-theme-card=\"{$key}\"", false)->assertSee($theme->description);
        }
        $page->assertDontSee('data-theme-form="classic"', false)->assertSee('data-theme-form="bold"', false);
    }

    public function test_switching_brings_the_themes_colors_and_keeps_the_old_ones(): void
    {
        $this->tenant->update(self::MINE);
        $this->use('boutique')->assertRedirect($this->url('admin/appearance/themes'));

        $store = $this->tenant->fresh();
        $this->assertSame('boutique', $store->theme);
        $this->assertSame(app(ThemeRegistry::class)->find('boutique')->colors['accent_color'], $store->accent_color);
        $this->assertEquals(self::MINE, $store->theme_settings['classic']['colors']);
        $this->shop('/')->assertSee('data-theme="boutique"', false);
    }

    public function test_every_theme_remembers_its_own_colors(): void
    {
        $this->tenant->update(self::MINE);
        $this->use('boutique');
        $this->asOwner()->put($this->url('admin/appearance'), ['accent_color' => '#0000aa', 'text_color' => '#000022'])->assertSessionHasNoErrors();
        $boutique = $this->colors();
        $this->use('fresh');
        $this->use('classic');
        $this->assertEquals(self::MINE, $this->colors());
        $this->use('boutique');
        $this->assertEquals($boutique, $this->colors());
        $this->assertSame('#0000aa', $this->colors()['accent_color']);
    }

    public function test_choosing_the_current_theme_again_changes_nothing(): void
    {
        $this->tenant->update(self::MINE);
        $this->use('classic')->assertRedirect();
        $this->assertEquals(self::MINE, $this->colors());
        $this->assertNull($this->tenant->fresh()->theme_settings);
    }

    public function test_an_unknown_theme_is_refused(): void
    {
        $this->use('nope')->assertNotFound();
        $this->asOwner()->get($this->url('admin/appearance/themes/nope/preview/home'))->assertNotFound();
        $this->asOwner()->get($this->url('admin/appearance/themes/bold/preview/checkout'))->assertNotFound();
        $this->assertSame('classic', $this->tenant->fresh()->theme);
    }

    public function test_preview_shows_the_real_pages_and_changes_nothing(): void
    {
        $before = $this->tenant->fresh()->getAttributes();
        foreach (['home' => 'New Arrivals', 'product' => 'Add to Shopping Bag', 'cart' => 'Proceed to Checkout'] as $page => $text) {
            $this->asOwner()->get($this->url("admin/appearance/themes/fresh/preview/{$page}"))->assertOk()
                ->assertSee('data-theme="fresh"', false)->assertSee('--accent-color: #0f766e;', false)->assertSee('noindex', false)->assertSessionMissing('cart');
        }
        $this->assertSame($before, $this->tenant->fresh()->getAttributes());
        $this->shop('/')->assertDontSee('data-theme', false);
    }

    public function test_preview_uses_the_colors_a_switch_would_restore(): void
    {
        $this->tenant->update(self::MINE);
        $this->use('bold');
        $this->asOwner()->get($this->url('admin/appearance/themes/classic/preview/home'))
            ->assertSee('--accent-color: #222222;', false)->assertDontSee('data-theme', false);
    }

    public function test_a_store_without_products_can_still_preview(): void
    {
        Product::query()->delete();
        $this->asOwner()->get($this->url('admin/appearance/themes'))->assertOk()->assertDontSee('data-preview-page="product"', false);
        foreach (['home', 'cart'] as $page) {
            $this->asOwner()->get($this->url("admin/appearance/themes/bold/preview/{$page}"))->assertOk();
        }
    }

    public function test_only_the_owner_can_preview_or_switch(): void
    {
        $paths = ['admin/appearance/themes', 'admin/appearance/themes/bold/preview/home'];
        foreach ($paths as $path) {
            $this->shop($path)->assertRedirect();
        }
        $staff = $this->makeStaff();
        foreach ($paths as $path) {
            $this->actingAs($staff, 'client')->get($this->url($path))->assertForbidden();
        }
        $this->actingAs($staff, 'client')->put($this->url('admin/appearance/themes/bold'))->assertForbidden();
        $this->assertSame('classic', $this->tenant->fresh()->theme);
    }

    public function test_a_blocks_own_colors_survive_a_switch(): void
    {
        $style = ['background_color' => '#123456', 'text_color' => '#fedcba'];
        $section = $this->section('text_block', ['html' => 'Styled'], ['style' => $style]);
        $this->use('boutique');
        $this->assertEquals($style, $section->fresh()->style);
        $this->shop('/')->assertSee('--block-bg:#123456;--block-text:#fedcba;', false)->assertSee('data-theme="boutique"', false);
    }

    public function test_other_stores_keep_their_theme(): void
    {
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->use('minimal');
        $this->assertSame(['minimal', 'classic'], [$this->tenant->fresh()->theme, $other->fresh()->theme]);
    }
}
