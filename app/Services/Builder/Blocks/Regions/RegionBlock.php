<?php

namespace App\Services\Builder\Blocks\Regions;

use App\Models\StorefrontSection;
use App\Services\Builder\Blocks\Block;
use App\Services\Builder\BlockStyle;

/**
 * A part of the store's header or footer. Its view shows the standard look
 * when $part is empty, which is how the layout shows it for a store that never
 * changed its header or footer. The config is texts (empty = the standard
 * text) and choices, whose first option is the default.
 */
abstract class RegionBlock extends Block
{
    public const HEADER = 'header';
    public const FOOTER = 'footer';

    protected const SHOW = ['show' => 'Show', 'hide' => 'Hide'];

    abstract public function region(): string;

    /** Whether a header or footer starts with this part visible. */
    public function shownByDefault(): bool
    {
        return true;
    }

    public function allowedIn(?string $region): bool
    {
        return $region === $this->region();
    }

    public function single(): bool
    {
        return true;
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function headings(): array
    {
        return [];
    }

    public function styles(): array
    {
        $styles = [BlockStyle::BACKGROUND, BlockStyle::TEXT, BlockStyle::PADDING_TOP, BlockStyle::PADDING_BOTTOM];

        return $this->essential() ? $styles : [...$styles, BlockStyle::HIDE_ON];
    }

    public function defaults(): array
    {
        return $this->normalize([]);
    }

    public function rules(): array
    {
        return array_map(fn ($field) => isset($field['options'])
            ? ['nullable', 'in:' . implode(',', array_keys($field['options']))]
            : ['nullable', 'string', 'max:' . ($field['max'] ?? 255)], array_column($this->fields(), null, 'name'));
    }

    public function normalize(array $config): array
    {
        $clean = [];
        foreach ($this->fields() as $field) {
            $value = is_scalar($config[$field['name']] ?? null) ? trim((string) $config[$field['name']]) : '';
            $clean[$field['name']] = isset($field['options']) && ! isset($field['options'][$value]) ? array_key_first($field['options']) : $value;
        }

        return $clean;
    }

    public function resolve(StorefrontSection $section): ?array
    {
        return ['part' => $this->normalize($section->config ?? [])];
    }

    public function props(array $resolved, array $context): array
    {
        return $resolved['data'];
    }
}
