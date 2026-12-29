<?php

namespace App\Services\Theme;

use App\Models\Tenant;

/**
 * What a store changes about a theme besides its colors: text sizes, buttons
 * and page width. Kept per theme in tenants.theme_settings as
 * {"<theme>": {"style": {...}}}. A field that is left alone is not stored, and
 * the theme decides. Each choice becomes a data attribute on <html>, which
 * resources/css/theme-style.css styles by.
 */
final class ThemeStyle
{
    /** field => label, help and options (value => label); every field also has the theme's own look. */
    public const FIELDS = [
        'heading_size' => ['label' => 'Heading size', 'help' => 'The titles of your pages and sections.', 'options' => ['sm' => 'Smaller', 'lg' => 'Larger', 'xl' => 'Largest']],
        'text_size' => ['label' => 'Text size', 'help' => 'All text of the store; headings grow and shrink with it.', 'options' => ['sm' => 'Smaller', 'lg' => 'Larger', 'xl' => 'Largest']],
        'button_corners' => ['label' => 'Button corners', 'help' => null, 'options' => ['square' => 'Square', 'rounded' => 'Rounded', 'pill' => 'Pill']],
        'button_style' => ['label' => 'Button style', 'help' => 'An outline button has a white inside and fills when pointed at.', 'options' => ['outline' => 'Outline']],
        'page_width' => ['label' => 'Page width', 'help' => 'How wide the content may get on large screens.', 'options' => ['narrow' => 'Narrow', 'wide' => 'Wide', 'full' => 'The whole screen']],
    ];

    /** What the theme's own look is called where that says more than "Theme default". */
    public const DEFAULTS = ['button_style' => 'Filled'];

    /** @return array<string, string> the store's choices for a theme */
    public static function of(Tenant $tenant, Theme $theme): array
    {
        return self::clean($tenant->theme_settings[$theme->key]['style'] ?? []);
    }

    /** @return array<string, string> only known fields with known values, in the order of FIELDS */
    public static function clean(array $style): array
    {
        return array_filter(array_intersect_key(array_replace(self::FIELDS, $style), array_intersect_key($style, self::FIELDS)),
            fn ($value, $field) => is_string($value) && isset(self::FIELDS[$field]['options'][$value]), ARRAY_FILTER_USE_BOTH);
    }

    /** A button color as text on white, or $text when it would be hard to read there. */
    public static function readable(string $color, string $text): string
    {
        $channels = array_map(fn ($hex) => hexdec($hex) / 255, str_split(ltrim($color, '#'), 2));
        [$r, $g, $b] = array_map(fn ($c) => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $channels);

        return 1.05 / (0.2126 * $r + 0.7152 * $g + 0.0722 * $b + 0.05) >= 4.5 ? $color : $text;
    }
}
