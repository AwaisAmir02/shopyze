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
 *           theme-button-radius is our own: the corners of every button.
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

        'boutique' => [
            'name' => 'Boutique',
            'description' => 'Warm and elegant: serif headings and square corners.',
            'colors' => [
                'primary_color' => '#7c5c3e',
                'accent_color' => '#7c5c3e',
                'button_color' => '#7c5c3e',
                'button_text_color' => '#ffffff',
                'background_color' => '#faf7f2',
                'text_color' => '#2b2118',
            ],
            'font' => [
                'family' => "Lato, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Lato:wght@400;700&display=swap',
            ],
            'heading_font' => [
                'family' => "'Playfair Display', Georgia, serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap',
            ],
            'tokens' => [
                'radius-md' => '0px',
                'radius-lg' => '0px',
                'radius-xl' => '0px',
                'radius-2xl' => '0px',
                'radius-3xl' => '0px',
                'theme-button-radius' => '0px',
                'font-weight-extrabold' => '600',
                'font-weight-black' => '700',
            ],
            'cards' => 'flat',
            'buttons' => null,
        ],

        'fresh' => [
            'name' => 'Fresh',
            'description' => 'Light and friendly: soft shadows, round corners and pill buttons.',
            'colors' => [
                'primary_color' => '#0f766e',
                'accent_color' => '#0f766e',
                'button_color' => '#0f766e',
                'button_text_color' => '#ffffff',
                'background_color' => '#f3faf7',
                'text_color' => '#12302b',
            ],
            'font' => [
                'family' => "Nunito, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap',
            ],
            'heading_font' => null,
            'tokens' => [
                'radius-md' => '0.5rem',
                'radius-lg' => '0.75rem',
                'radius-xl' => '1rem',
                'radius-2xl' => '1.5rem',
                'radius-3xl' => '2rem',
                'theme-button-radius' => '9999px',
            ],
            'cards' => 'soft',
            'buttons' => null,
        ],

        'bold' => [
            'name' => 'Bold',
            'description' => 'Loud and confident: heavy type, thick borders, capital buttons.',
            'colors' => [
                'primary_color' => '#c2410c',
                'accent_color' => '#c2410c',
                'button_color' => '#c2410c',
                'button_text_color' => '#ffffff',
                'background_color' => '#ffffff',
                'text_color' => '#0a0a0a',
            ],
            'font' => [
                'family' => "Archivo, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&display=swap',
            ],
            'heading_font' => null,
            'tokens' => [
                'radius-md' => '0.125rem',
                'radius-lg' => '0.25rem',
                'radius-xl' => '0.25rem',
                'radius-2xl' => '0.375rem',
                'radius-3xl' => '0.5rem',
                'theme-button-radius' => '0.25rem',
            ],
            'cards' => 'outlined',
            'buttons' => 'caps',
        ],

        'minimal' => [
            'name' => 'Minimal',
            'description' => 'Black, white and quiet: thin lines and no shadows.',
            'colors' => [
                'primary_color' => '#18181b',
                'accent_color' => '#18181b',
                'button_color' => '#18181b',
                'button_text_color' => '#ffffff',
                'background_color' => '#ffffff',
                'text_color' => '#18181b',
            ],
            'font' => [
                'family' => "Inter, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap',
            ],
            'heading_font' => null,
            'tokens' => [
                'radius-md' => '0.25rem',
                'radius-lg' => '0.25rem',
                'radius-xl' => '0.375rem',
                'radius-2xl' => '0.5rem',
                'radius-3xl' => '0.75rem',
                'theme-button-radius' => '0.375rem',
                'font-weight-extrabold' => '700',
                'font-weight-black' => '700',
            ],
            'cards' => 'hairline',
            'buttons' => null,
        ],

        'artisan' => [
            'name' => 'Artisan',
            'description' => 'Earthy and handmade: terracotta on cream, with classic book lettering.',
            'colors' => [
                'primary_color' => '#9a3412',
                'accent_color' => '#9a3412',
                'button_color' => '#9a3412',
                'button_text_color' => '#ffffff',
                'background_color' => '#fbf6ee',
                'text_color' => '#33231a',
            ],
            'font' => [
                'family' => "'Work Sans', sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;500;600;700&display=swap',
            ],
            'heading_font' => [
                'family' => "'Cormorant Garamond', Georgia, serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&display=swap',
            ],
            'tokens' => [
                'radius-md' => '0.25rem',
                'radius-lg' => '0.375rem',
                'radius-xl' => '0.5rem',
                'radius-2xl' => '0.5rem',
                'radius-3xl' => '0.75rem',
                'theme-button-radius' => '0.375rem',
            ],
            'cards' => 'hairline',
            'buttons' => null,
        ],

        'luxe' => [
            'name' => 'Luxe',
            'description' => 'Deep burgundy, engraved capitals and sharp corners, for special things.',
            'colors' => [
                'primary_color' => '#6b1d34',
                'accent_color' => '#6b1d34',
                'button_color' => '#6b1d34',
                'button_text_color' => '#ffffff',
                'background_color' => '#fbf8f6',
                'text_color' => '#24161a',
            ],
            'font' => [
                'family' => "Montserrat, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap',
            ],
            'heading_font' => [
                'family' => "Cinzel, Georgia, serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&display=swap',
            ],
            'tokens' => [
                'radius-md' => '0px',
                'radius-lg' => '0px',
                'radius-xl' => '0px',
                'radius-2xl' => '0px',
                'radius-3xl' => '0px',
                'theme-button-radius' => '0px',
                'font-weight-extrabold' => '600',
                'font-weight-black' => '700',
            ],
            'cards' => 'flat',
            'buttons' => 'caps',
        ],

        'playful' => [
            'name' => 'Playful',
            'description' => 'Cheerful and round: bright purple, chunky headings and pill buttons.',
            'colors' => [
                'primary_color' => '#7e22ce',
                'accent_color' => '#7e22ce',
                'button_color' => '#7e22ce',
                'button_text_color' => '#ffffff',
                'background_color' => '#fdf7ff',
                'text_color' => '#2e1445',
            ],
            'font' => [
                'family' => "Quicksand, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap',
            ],
            'heading_font' => [
                'family' => "'Baloo 2', sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&display=swap',
            ],
            'tokens' => [
                'radius-md' => '0.75rem',
                'radius-lg' => '1rem',
                'radius-xl' => '1.25rem',
                'radius-2xl' => '1.75rem',
                'radius-3xl' => '2.25rem',
                'theme-button-radius' => '9999px',
            ],
            'cards' => 'soft',
            'buttons' => null,
        ],

        'circuit' => [
            'name' => 'Circuit',
            'description' => 'Crisp and technical: electric blue, wide letters and thin frames.',
            'colors' => [
                'primary_color' => '#1d4ed8',
                'accent_color' => '#1d4ed8',
                'button_color' => '#1d4ed8',
                'button_text_color' => '#ffffff',
                'background_color' => '#f5f8ff',
                'text_color' => '#0b1530',
            ],
            'font' => [
                'family' => "'DM Sans', sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap',
            ],
            'heading_font' => [
                'family' => "'Space Grotesk', sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&display=swap',
            ],
            'tokens' => [
                'radius-md' => '0.25rem',
                'radius-lg' => '0.375rem',
                'radius-xl' => '0.5rem',
                'radius-2xl' => '0.625rem',
                'radius-3xl' => '0.75rem',
                'theme-button-radius' => '0.5rem',
                'font-weight-extrabold' => '700',
                'font-weight-black' => '700',
            ],
            'cards' => 'hairline',
            'buttons' => null,
        ],

        'garden' => [
            'name' => 'Garden',
            'description' => 'Calm and natural: forest green, soft serif headings and tinted cards.',
            'colors' => [
                'primary_color' => '#2f5d3a',
                'accent_color' => '#2f5d3a',
                'button_color' => '#2f5d3a',
                'button_text_color' => '#ffffff',
                'background_color' => '#f6f8f1',
                'text_color' => '#1d2b20',
            ],
            'font' => [
                'family' => "Karla, sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Karla:wght@400;500;600;700&display=swap',
            ],
            'heading_font' => [
                'family' => "Fraunces, Georgia, serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700&display=swap',
            ],
            'tokens' => [
                'radius-md' => '0.5rem',
                'radius-lg' => '0.75rem',
                'radius-xl' => '0.875rem',
                'radius-2xl' => '1.25rem',
                'radius-3xl' => '1.5rem',
                'theme-button-radius' => '0.875rem',
                'font-weight-extrabold' => '600',
                'font-weight-black' => '700',
            ],
            'cards' => 'tinted',
            'buttons' => null,
        ],

        'editorial' => [
            'name' => 'Editorial',
            'description' => 'Like a magazine: big serif headings, lots of paper and cards without a box.',
            'colors' => [
                'primary_color' => '#1e3a5f',
                'accent_color' => '#1e3a5f',
                'button_color' => '#1e3a5f',
                'button_text_color' => '#ffffff',
                'background_color' => '#f9f7f3',
                'text_color' => '#16202e',
            ],
            'font' => [
                'family' => "'Source Sans 3', sans-serif",
                'url' => 'https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&display=swap',
            ],
            'heading_font' => [
                'family' => "'DM Serif Display', Georgia, serif",
                'url' => 'https://fonts.googleapis.com/css2?family=DM+Serif+Display&display=swap',
            ],
            'tokens' => [
                'radius-md' => '0px',
                'radius-lg' => '0px',
                'radius-xl' => '0px',
                'radius-2xl' => '0.125rem',
                'radius-3xl' => '0.125rem',
                'theme-button-radius' => '0px',
                'font-weight-bold' => '600',
                'font-weight-extrabold' => '400',
                'font-weight-black' => '400',
            ],
            'cards' => 'lined',
            'buttons' => 'caps',
        ],

    ],

];
