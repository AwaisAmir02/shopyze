<?php

namespace App\Services\Builder\Blocks;

use App\Models\MenuItem;
use App\Models\StorefrontSection;
use App\Services\Media\MediaLibrary;

/** Up to four columns side by side, each with small blocks of its own: headings, texts, images and buttons. */
class ColumnsBlock extends Block
{
    public const MAX_COLUMNS = 4;
    public const MAX_ITEMS = 12;
    public const KINDS = ['heading' => 'Heading', 'text' => 'Text', 'image' => 'Image', 'button' => 'Button'];

    public function type(): string
    {
        return 'columns';
    }

    public function label(): string
    {
        return 'Columns';
    }

    public function icon(): string
    {
        return 'M4 5h6v14H4zM14 5h6v14h-6z';
    }

    public function view(): string
    {
        return 'components.storefront.columns';
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function defaults(): array
    {
        return $this->normalize(['columns' => [
            ['items' => [['kind' => 'heading', 'text' => 'First column'], ['kind' => 'text', 'text' => 'Write something here.']]],
            ['items' => [['kind' => 'heading', 'text' => 'Second column'], ['kind' => 'text', 'text' => 'Write something here.']]],
        ]]);
    }

    public function fields(): array
    {
        return [
            ['name' => 'columns', 'label' => 'Columns', 'type' => 'repeater', 'item' => 'Column', 'fields' => [
                ['name' => 'items', 'label' => 'In this column', 'type' => 'repeater', 'item' => 'Item', 'fields' => [
                    ['name' => 'kind', 'label' => 'Kind', 'type' => 'select', 'options' => self::KINDS],
                    ['name' => 'text', 'label' => 'Text', 'type' => 'textarea', 'when' => ['kind' => ['heading', 'text', 'button']]],
                    ['name' => 'image_url', 'label' => 'Image', 'type' => 'image', 'when' => ['kind' => ['image']]],
                    ['name' => 'alt', 'label' => 'Image description (alt text)', 'type' => 'text', 'when' => ['kind' => ['image']]],
                    ['name' => 'url', 'label' => 'Link', 'type' => 'url', 'when' => ['kind' => ['image', 'button']]],
                ]],
            ]],
        ];
    }

    public function rules(): array
    {
        $item = 'columns.*.items.*';

        return [
            'columns' => ['required', 'array', 'max:' . self::MAX_COLUMNS],
            'columns.*.items' => ['nullable', 'array', 'max:' . self::MAX_ITEMS],
            "{$item}.kind" => ['nullable', 'in:' . implode(',', array_keys(self::KINDS))],
            "{$item}.text" => ['nullable', 'string', 'max:2000'],
            "{$item}.image_url" => MediaLibrary::urlRules(),
            "{$item}.alt" => ['nullable', 'string', 'max:255'],
            "{$item}.url" => ["required_if:{$item}.kind,button", 'nullable', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'columns.required' => 'Add at least one column.',
            'columns.max' => 'There can be at most ' . self::MAX_COLUMNS . ' columns.',
            'columns.*.items.max' => 'A column can hold at most ' . self::MAX_ITEMS . ' items.',
            'columns.*.items.*.url.required_if' => 'Give the button a link.',
            'columns.*.items.*.url.regex' => 'The link must be a full web address (https://…), a path on your store starting with / (e.g. /pages/about), #anchor, mailto: or tel: link.',
        ];
    }

    /** An item without its text (or image) is dropped; an empty column stays, as space. */
    public function normalize(array $config): array
    {
        $columns = [];
        foreach (array_slice($this->rows($config['columns'] ?? null), 0, self::MAX_COLUMNS) as $column) {
            $items = [];
            foreach (array_slice($this->rows($column['items'] ?? null), 0, self::MAX_ITEMS) as $item) {
                $kind = isset(self::KINDS[$item['kind'] ?? '']) ? $item['kind'] : 'text';
                $clean = ['kind' => $kind];
                foreach (match ($kind) {
                    'image' => ['image_url', 'alt', 'url'],
                    'button' => ['text', 'url'],
                    default => ['text'],
                } as $key) {
                    $clean[$key] = is_scalar($item[$key] ?? null) ? trim((string) $item[$key]) : '';
                }
                if ($clean[$kind === 'image' ? 'image_url' : 'text'] !== '') {
                    $items[] = $clean;
                }
            }
            $columns[] = ['items' => $items];
        }

        return ['columns' => $columns];
    }

    public function allowedIn(?string $region): bool
    {
        return true;
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $data = $this->normalize($section->config ?? []);
        foreach ($data['columns'] as &$column) {
            foreach ($column['items'] as $i => $item) {
                // Re-checked here so a stored javascript: link can never render.
                if (isset($item['url']) && ! preg_match(MenuItem::URL_PATTERN, $item['url'])) {
                    $column['items'][$i]['url'] = '';
                }
            }
        }
        unset($column);

        return $section->title || $section->subtitle || collect($data['columns'])->contains(fn ($column) => $column['items']) ? $data : null;
    }

    /** @return list<array> */
    private function rows(mixed $rows): array
    {
        return array_values(array_filter(is_array($rows) ? $rows : [], 'is_array'));
    }
}
