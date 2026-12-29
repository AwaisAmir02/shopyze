<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;

class DividerBlock extends Block
{
    public const STYLES = ['line' => 'Line', 'space' => 'Blank space'];
    public const SIZES = ['sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large'];

    public function type(): string
    {
        return 'divider';
    }

    public function label(): string
    {
        return 'Divider / spacer';
    }

    public function icon(): string
    {
        return 'M4 12h16';
    }

    public function view(): string
    {
        return 'components.storefront.divider';
    }

    public function headings(): array
    {
        return [];
    }

    public function styles(): array
    {
        return [BlockStyle::BACKGROUND, BlockStyle::PADDING, BlockStyle::WIDTH, BlockStyle::HIDE_ON];
    }

    public function defaults(): array
    {
        return ['style' => 'line', 'size' => 'md'];
    }

    public function presets(): array
    {
        return [
            'default' => ['label' => 'Divider', 'config' => $this->defaults()],
            'spacer' => ['label' => 'Spacer', 'config' => ['style' => 'space'] + $this->defaults()],
        ];
    }

    public function fields(): array
    {
        return [
            ['name' => 'style', 'label' => 'Style', 'type' => 'select', 'options' => self::STYLES],
            ['name' => 'size', 'label' => 'Spacing', 'type' => 'select', 'options' => self::SIZES],
        ];
    }

    public function rules(): array
    {
        return [
            'style' => ['required', 'in:' . implode(',', array_keys(self::STYLES))],
            'size' => ['required', 'in:' . implode(',', array_keys(self::SIZES))],
        ];
    }

    public function normalize(array $config): array
    {
        return [
            'style' => ($config['style'] ?? 'line') === 'space' ? 'space' : 'line',
            'size' => isset(self::SIZES[$config['size'] ?? '']) ? $config['size'] : 'md',
        ];
    }

    public function allowedIn(?string $region): bool
    {
        return true;
    }

    public function resolve(StorefrontSection $section): ?array
    {
        return $this->normalize($section->config ?? []);
    }

    protected function formMap(): array
    {
        return ['divider_style' => 'style', 'divider_size' => 'size'];
    }
}
