<?php

/*
 * The storefront themes a store can choose (tenants.theme holds the key).
 *
 *   colors  Defaults for the store's six color settings. The store's own
 *           values, in the tenants table, always win.
 *   font    CSS font-family, and the stylesheet that loads it.
 *   heading_font  The same for headings; null = the body font.
 *   tokens  CSS variables the theme changes. Tailwind's utilities read them
 *           (rounded-2xl is var(--radius-2xl)), so they restyle every page.
 *   cards, buttons  Named styles in resources/css/themes.css; null = none.
 *
 * Classic is the look every store had before themes: it changes nothing, and
 * its pages must keep rendering exactly as they are.
 */

return [

    'default' => 'classic',

    'themes' => [

        'classic' => [
            'name' => 'Classic',
            'description' => 'Clean and familiar, in your own brand colors.',
            'colors' => [
                'primary_color' => '#4f46e5',
                'accent_color' => '#4f46e5',
                'button_color' => '#4f46e5',
                'button_text_color' => '#ffffff',
                'background_color' => '#ffffff',
                'text_color' => '#1c211d',
            ],
            'font' => [
                'family' => "'Plus Jakarta Sans', sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap',
            ],
            'heading_font' => null,
            'tokens' => [],
            'cards' => null,
            'buttons' => null,
        ],

    ],

];
