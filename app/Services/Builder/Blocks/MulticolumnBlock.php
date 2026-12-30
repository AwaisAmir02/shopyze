<?php

namespace App\Services\Builder\Blocks;

use App\Models\MenuItem;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;
use App\Services\Builder\Blocks\Concerns\HasRows;
use App\Support\BlockIcons;
use Illuminate\Validation\Rule;

/** Short texts side by side, each with an icon. */
class MulticolumnBlock extends Block
{
    use HasRows;

    public function type(): string
    {
        return 'multicolumn';
    }

    public function label(): string
    {
        return 'Columns with icons';
    }

    public function icon(): string
    {
        return 'M5 5h3v3H5zM10.5 5h3v3h-3zM16 5h3v3h-3zM4 12h5M10 12h4M15 12h5M4 16h5M10 16h4M15 16h5';
    }

    public function view(): string
    {
        return 'components.storefront.multicolumn';
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function styles(): array
    {
        return BlockStyle::ALL;
    }

    public function defaults(): array
    {
        $item = ['link_label' => '', 'link_url' => ''];

        return ['items' => [
            ['icon' => 'truck', 'heading' => 'Fast delivery', 'text' => 'Say how quickly orders arrive.'] + $item,
            ['icon' => 'return', 'heading' => 'Easy returns', 'text' => 'Say how a return works.'] + $item,
            ['icon' => 'chat', 'heading' => 'Here to help', 'text' => 'Say how shoppers reach you.'] + $item,
        ]];
    }

    public function fields(): array
    {
        return [
            ['name' => 'items', 'label' => 'Columns', 'type' => 'repeater', 'item' => 'Column', 'fields' => [
                ['name' => 'icon', 'label' => 'Icon', 'type' => 'select', 'options' => ['' => 'None'] + BlockIcons::options()],
                ['name' => 'heading', 'label' => 'Heading', 'type' => 'text'],
                ['name' => 'text', 'label' => 'Text', 'type' => 'textarea'],
                ['name' => 'link_label', 'label' => 'Link text (optional)', 'type' => 'text'],
                ['name' => 'link_url', 'label' => 'Link', 'type' => 'url'],
            ]],
        ];
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'max:12'],
            'items.*.icon' => ['nullable', Rule::in(array_keys(BlockIcons::options()))],
            'items.*.heading' => ['nullable', 'string', 'max:120'],
            'items.*.text' => ['nullable', 'string', 'max:1000'],
            'items.*.link_label' => ['nullable', 'string', 'max:60'],
            'items.*.link_url' => ['nullable', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one column.',
            'items.*.link_url.regex' => 'The link must be a full web address (https://…), a path on your store starting with / (e.g. /pages/about), #anchor, mailto: or tel: link.',
        ];
    }

    public function normalize(array $config): array
    {
        return ['items' => $this->cleanRows($config['items'] ?? [], ['icon', 'heading', 'text', 'link_label', 'link_url'], ['heading', 'text'])];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $items = array_map(fn ($item) => [
            'icon' => BlockIcons::path($item['icon']),
            // Checked here too, so a stored javascript: link can never render.
            'link_url' => filled($item['link_label']) && preg_match(MenuItem::URL_PATTERN, (string) $item['link_url']) ? $item['link_url'] : null,
        ] + $item, $this->normalize($section->config ?? [])['items']);

        return $items ? ['items' => $items] : null;
    }
}
