<?php

namespace App\Services\Builder\Blocks;

use App\Models\MenuItem;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;

class ButtonBlock extends Block
{
    public const LOOKS = ['solid' => 'Solid', 'outline' => 'Outline'];

    public function type(): string
    {
        return 'button';
    }

    public function label(): string
    {
        return 'Button';
    }

    public function icon(): string
    {
        return 'M6 8h12a4 4 0 010 8H6a4 4 0 010-8zM9 12h6';
    }

    public function view(): string
    {
        return 'components.storefront.button';
    }

    public function headings(): array
    {
        return [];
    }

    /** The button itself uses the store's button colors (Appearance > Branding). */
    public function styles(): array
    {
        return BlockStyle::without(BlockStyle::TEXT, BlockStyle::COLUMNS, BlockStyle::COLUMNS_PHONE);
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function defaults(): array
    {
        return ['label' => 'Shop now', 'url' => '/', 'look' => 'solid'];
    }

    public function fields(): array
    {
        return [
            ['name' => 'label', 'label' => 'Label', 'type' => 'text'],
            ['name' => 'url', 'label' => 'Link', 'type' => 'url'],
            ['name' => 'look', 'label' => 'Look', 'type' => 'select', 'options' => self::LOOKS, 'help' => 'Uses your store’s button colors from Appearance → Branding.'],
        ];
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'url' => ['required', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN],
            'look' => ['required', 'in:' . implode(',', array_keys(self::LOOKS))],
        ];
    }

    public function messages(): array
    {
        return [
            'label.required' => 'Give the button a label.',
            'url.required' => 'Give the button a link.',
            'url.regex' => 'The link must be a full web address (https://…), a path on your store starting with / (e.g. /pages/about), #anchor, mailto: or tel: link.',
        ];
    }

    public function normalize(array $config): array
    {
        return [
            'label' => trim((string) ($config['label'] ?? '')),
            'url' => trim((string) ($config['url'] ?? '')),
            'look' => isset(self::LOOKS[$config['look'] ?? '']) ? $config['look'] : 'solid',
        ];
    }

    public function allowedIn(?string $region): bool
    {
        return true;
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $data = $this->normalize($section->config ?? []);

        // The link is re-checked here so a stored javascript: link can never render.
        return $data['label'] !== '' && preg_match(MenuItem::URL_PATTERN, $data['url']) ? $data : null;
    }
}
