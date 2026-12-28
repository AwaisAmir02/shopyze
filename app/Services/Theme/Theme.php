<?php

namespace App\Services\Theme;

/** One theme from config/themes.php. */
class Theme
{
    /** The store's color settings (tenants columns) a theme has defaults for. */
    public const COLORS = ['primary_color', 'accent_color', 'button_color', 'button_text_color', 'background_color', 'text_color'];

    /**
     * @param array<string, string> $colors
     * @param array{family: string, url: string} $font
     * @param array{family: string, url: string}|null $headingFont
     * @param array<string, string> $tokens
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $description,
        public readonly array $colors,
        public readonly array $font,
        public readonly ?array $headingFont,
        public readonly array $tokens,
        public readonly ?string $cards,
        public readonly ?string $buttons,
    ) {
    }

    public static function fromConfig(string $key, array $config): self
    {
        return new self(
            $key,
            $config['name'],
            $config['description'],
            $config['colors'],
            $config['font'],
            $config['heading_font'],
            $config['tokens'],
            $config['cards'],
            $config['buttons'],
        );
    }

    /** Classic: the look from before themes, which adds nothing to a page. */
    public function isClassic(): bool
    {
        return $this->key === 'classic';
    }
}
