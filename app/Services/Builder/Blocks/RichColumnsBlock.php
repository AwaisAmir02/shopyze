<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Support\RichText;
use Illuminate\Validation\Rule;

/** Up to three columns of formatted text: headings, lists, links and images. */
class RichColumnsBlock extends Block
{
    public const MAX_COLUMNS = 3;
    public const LAYOUTS = ['equal' => 'Equal', 'left' => 'First one wider', 'right' => 'Last one wider'];

    public function type(): string
    {
        return 'rich_columns';
    }

    public function label(): string
    {
        return 'Rich text in columns';
    }

    public function icon(): string
    {
        return 'M4 5h7M4 9h7M4 13h7M4 17h4M13 5h7M13 9h7M13 13h7M13 17h4';
    }

    public function view(): string
    {
        return 'components.storefront.rich-columns';
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function defaults(): array
    {
        return ['columns' => [['html' => '<div>Write the first column here.</div>'], ['html' => '<div>Write the second column here.</div>']], 'layout' => 'equal'];
    }

    public function fields(): array
    {
        return [
            ['name' => 'columns', 'label' => 'Columns', 'type' => 'repeater', 'item' => 'Column', 'fields' => [
                ['name' => 'html', 'label' => 'Text', 'type' => 'richtext'],
            ]],
            ['name' => 'layout', 'label' => 'Widths', 'type' => 'select', 'options' => self::LAYOUTS, 'help' => 'With three columns they are always equal.'],
        ];
    }

    public function rules(): array
    {
        return [
            'columns' => ['required', 'array', 'max:' . self::MAX_COLUMNS],
            'columns.*.html' => ['nullable', 'string', 'max:' . RichText::MAX_LENGTH],
            'layout' => ['nullable', Rule::in(array_keys(self::LAYOUTS))],
        ];
    }

    public function messages(): array
    {
        return ['columns.required' => 'Add at least one column.', 'columns.max' => 'There can be at most ' . self::MAX_COLUMNS . ' columns.'];
    }

    /** An empty column stays, as space. */
    public function normalize(array $config): array
    {
        $columns = array_filter(is_array($config['columns'] ?? null) ? $config['columns'] : [], 'is_array');

        return [
            'columns' => array_map(fn ($column) => ['html' => RichText::sanitize($column['html'] ?? '')], array_values(array_slice($columns, 0, self::MAX_COLUMNS))),
            'layout' => isset(self::LAYOUTS[$config['layout'] ?? '']) ? $config['layout'] : 'equal',
        ];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        // Sanitized again, for rows that were not saved through the builder.
        $config = $this->normalize($section->config ?? []);

        return collect($config['columns'])->contains(fn ($column) => ! RichText::isBlank($column['html'])) ? $config : null;
    }
}
