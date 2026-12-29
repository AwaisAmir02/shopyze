<?php

namespace App\Services\Theme;

use App\Models\Tenant;
use Illuminate\Support\HtmlString;

/** A theme in a store's colors: what the storefront layout needs to apply it. */
class StoreTheme
{
    /**
     * @param array<string, string> $colors one for each of Theme::COLORS
     * @param array<string, string> $style the store's choices (ThemeStyle)
     */
    public function __construct(
        public readonly Theme $theme,
        private readonly array $colors,
        private readonly array $style = [],
    ) {
    }

    public static function of(Tenant $tenant, Theme $theme): self
    {
        $colors = [];
        foreach (Theme::COLORS as $field) {
            $colors[$field] = $tenant->{$field} ?? $theme->colors[$field];
        }

        return new self($theme, $colors, ThemeStyle::of($tenant, $theme));
    }

    public function color(string $field): string
    {
        return $this->colors[$field];
    }

    /** Stylesheets of the theme's fonts. @return list<string> */
    public function fontUrls(): array
    {
        return array_values(array_unique(array_filter([$this->theme->font['url'], $this->theme->headingFont['url'] ?? null])));
    }

    public function fontFamily(): HtmlString
    {
        return new HtmlString($this->theme->font['family']);
    }

    /** Attributes for the <html> element, which resources/css/themes.css and theme-style.css style by. */
    public function attributes(): HtmlString
    {
        $attributes = '';
        if (! $this->theme->isClassic()) {
            $attributes = " data-theme=\"{$this->theme->key}\"";
            foreach (['cards' => $this->theme->cards, 'buttons' => $this->theme->buttons] as $name => $value) {
                $attributes .= $value ? " data-{$name}=\"{$value}\"" : '';
            }
        }
        foreach ($this->style as $field => $value) {
            $attributes .= ' data-' . str_replace('_', '-', $field) . "=\"{$value}\"";
        }

        return new HtmlString($attributes);
    }

    /** The theme's CSS variables, for the layout's :root rule. */
    public function variables(): HtmlString
    {
        $tokens = $this->theme->tokens;
        if ($this->theme->headingFont) {
            $tokens['theme-heading-font'] = $this->theme->headingFont['family'];
        }
        if (isset($this->style['button_corners'])) {
            unset($tokens['theme-button-radius']); // theme-style.css sets it
        }
        if (isset($this->style['button_style'])) {
            $tokens['button-ink'] = ThemeStyle::readable($this->colors['button_color'], $this->colors['text_color']);
        }

        return new HtmlString(implode(' ', array_map(fn ($name, $value) => "--{$name}: {$value};", array_keys($tokens), $tokens)));
    }
}
