<?php

namespace Tests\Feature\Theme;

use App\Services\Theme\ThemeRegistry;
use Illuminate\Support\Facades\File;
use Tests\Support\StoreTestCase;

class StarterThemesTest extends StoreTestCase
{
    private const NEW = ['boutique', 'fresh', 'bold', 'minimal', 'artisan', 'luxe', 'playful', 'circuit', 'garden', 'editorial'];

    public function test_the_themes_are_offered(): void
    {
        $this->assertSame(['classic', ...self::NEW], array_keys(app(ThemeRegistry::class)->all()));
    }

    public function test_a_theme_reaches_every_kind_of_page(): void
    {
        foreach (self::NEW as $key) {
            $this->tenant->update(['theme' => $key]);
            foreach (['/', '/product/classic-sport-sneaker', '/cart', '/login', '/pages/about'] as $path) {
                $this->shop($path)->assertOk()->assertSee("data-theme=\"{$key}\"", false)->assertSee('--theme-button-radius:', false);
            }
        }
    }

    public function test_boutique_loads_its_two_fonts(): void
    {
        $this->tenant->update(['theme' => 'boutique']);
        $this->shop('/')->assertSee('family=Lato:', false)->assertSee('family=Playfair+Display:', false)
            ->assertSee("--theme-heading-font: 'Playfair Display', Georgia, serif;", false)
            ->assertSee('body { font-family: Lato, sans-serif; }', false)->assertDontSee('Plus+Jakarta', false);
    }

    public function test_the_stores_own_colors_win_in_every_theme(): void
    {
        $this->tenant->update(['theme' => 'fresh', 'background_color' => '#fefefe', 'text_color' => '#101010']);
        $this->shop('/')->assertSee('--brand-bg: #fefefe;', false)->assertSee('--brand-text: #101010;', false);
    }

    public function test_default_colors_are_readable(): void
    {
        $light = fn (string $hex) => collect([[1, 0.2126], [3, 0.7152], [5, 0.0722]])->sum(function ($part) use ($hex) {
            $value = hexdec(substr($hex, $part[0], 2)) / 255;

            return $part[1] * ($value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4);
        });
        $contrast = fn (string $a, string $b) => (max($light($a), $light($b)) + 0.05) / (min($light($a), $light($b)) + 0.05);

        foreach (self::NEW as $key) {
            $colors = app(ThemeRegistry::class)->find($key)->colors;
            foreach ([['button_text_color', 'button_color'], ['accent_color', 'background_color'], ['text_color', 'background_color']] as [$front, $back]) {
                $this->assertGreaterThan(5, $contrast($colors[$front], $colors[$back]), "{$key}: {$front} on {$back}");
            }
        }
    }

    /** Classic has no data-theme, data-cards or data-buttons: only the rules that give every store its own colors reach it. */
    public function test_theme_css_reaches_classic_only_with_the_stores_colors(): void
    {
        $css = preg_replace('#/\*.*?\*/#s', '', File::get(resource_path('css/themes.css')));
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER);
        $this->assertNotEmpty($rules);
        $shared = [];
        foreach ($rules as [, $selectors, $body]) {
            foreach (preg_split('/,(?![^(]*\))/', trim($selectors)) as $selector) {
                if (! preg_match('/^html(\[data-(theme|cards|buttons)|:is\(\[data-cards)/', trim($selector))) {
                    $shared[trim($selector)] = $body;
                }
            }
        }

        $button = 'html:not([data-theme]) :is(a, button).bg-indigo-600:where(:not(:disabled))';
        $this->assertSame(['html', $button, "{$button}:hover"], array_keys($shared));
        // The indigo written into the pages is the store's accent, its buttons the store's button color.
        $this->assertDoesNotMatchRegularExpression('/^\s*(?!--store-accent|--color-indigo-)\S/m', trim($shared['html'], "\r\n"));
        $this->assertStringContainsString('--color-indigo-600: var(--store-accent);', $shared['html']);
        $this->assertStringContainsString('--store-accent: var(--accent-color, ', $shared['html']);
        $this->assertStringContainsString('background-color: var(--brand-button, ', $shared[$button]);
    }

    public function test_background_and_text_can_be_set_only_where_they_work(): void
    {
        $settings = fn () => $this->asOwner()->get($this->url('admin/appearance'))->assertOk();
        $settings()->assertDontSee('name="background_color"', false)->assertDontSee('name="text_color"', false)->assertSee('name="accent_color"', false);

        $this->tenant->update(['theme' => 'minimal']);
        $settings()->assertSee('name="background_color"', false)->assertSee('name="text_color"', false);
    }
}
