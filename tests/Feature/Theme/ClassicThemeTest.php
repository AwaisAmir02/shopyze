<?php

namespace Tests\Feature\Theme;

use App\Services\Theme\StoreTheme;
use App\Services\Theme\Theme;
use App\Services\Theme\ThemeRegistry;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Tests\Support\StoreTestCase;

class ClassicThemeTest extends StoreTestCase
{
    public function test_every_store_starts_on_classic(): void
    {
        $this->assertSame('classic', $this->tenant->fresh()->theme);
        $this->assertNull($this->tenant->fresh()->theme_settings);
        $this->assertSame('classic', app(ThemeRegistry::class)->forStore($this->tenant->fresh())->key);
    }

    public function test_classic_defaults_are_the_database_defaults(): void
    {
        $defaults = collect(Schema::getColumns('tenants'))->pluck('default', 'name');
        foreach (app(ThemeRegistry::class)->find('classic')->colors as $field => $color) {
            $this->assertSame($color, trim($defaults[$field], "'"), $field);
        }
    }

    public function test_classic_adds_nothing_to_the_page(): void
    {
        $classic = StoreTheme::of($this->tenant, app(ThemeRegistry::class)->find('classic'));
        $this->assertSame(['', ''], [(string) $classic->attributes(), (string) $classic->variables()]);
        $this->shop('/')->assertOk()
            ->assertSee('<html lang="en" dir="ltr" class="h-full bg-slate-50">', false)
            ->assertSee("body { font-family: 'Plus Jakarta Sans', sans-serif; }", false)
            ->assertSee('Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">', false);
    }

    public function test_the_store_keeps_its_own_colors(): void
    {
        $this->tenant->update(['accent_color' => '#111111', 'primary_color' => '#222222', 'button_color' => '#333333', 'button_text_color' => '#444444', 'background_color' => '#555555', 'text_color' => '#666666']);
        $page = $this->shop('/');
        foreach (['accent-color: #111111', 'accent-color-hover: #111111ee', 'accent-color-light: #11111115', 'brand-primary: #222222', 'brand-button: #333333', 'brand-button-text: #444444', 'brand-bg: #555555', 'brand-text: #666666'] as $variable) {
            $page->assertSee("--{$variable};", false);
        }
    }

    public function test_a_theme_that_no_longer_exists_falls_back_to_classic(): void
    {
        $this->tenant->update(['theme' => 'removed']);
        $this->shop('/')->assertOk()->assertDontSee('data-theme', false);
    }

    public function test_every_theme_is_complete(): void
    {
        foreach (app(ThemeRegistry::class)->all() as $key => $theme) {
            $this->assertEqualsCanonicalizing(Theme::COLORS, array_keys($theme->colors), $key);
            foreach ($theme->colors as $color) {
                $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $color, $key);
            }
        }
    }

    public function test_the_suspended_page_has_the_stores_theme_and_css(): void
    {
        $this->app->bind(Vite::class, fn () => new class extends Vite
        {
            public function __invoke($entrypoints, $buildDirectory = null)
            {
                return new HtmlString('[built: ' . implode(' ', (array) $entrypoints) . ']');
            }
        });
        $this->tenant->update(['status' => 'suspended', 'theme' => 'boutique', 'button_color' => '#123456']);

        $this->shop('/')->assertStatus(503)
            ->assertSee('[built: resources/css/app.css]', false)
            ->assertSee('data-theme="boutique"', false)
            ->assertSee('--brand-button: #123456;', false)
            ->assertSee('--theme-button-radius: 0px;', false)
            ->assertSee('Lato', false);
    }
}
