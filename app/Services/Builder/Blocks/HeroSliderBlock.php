<?php

namespace App\Services\Builder\Blocks;

use App\Models\MenuItem;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;
use App\Services\Builder\Blocks\Concerns\HasRows;
use App\Services\Media\MediaLibrary;
use Illuminate\Http\Request;

class HeroSliderBlock extends Block
{
    use HasRows;

    private const KEYS = ['image_url', 'heading', 'subheading', 'cta_text', 'cta_link'];

    public function type(): string
    {
        return 'hero_slider';
    }

    public function label(): string
    {
        return 'Hero slider';
    }

    public function icon(): string
    {
        return 'M4 5h16v14H4zM4 15l5-5 4 4 3-3 4 4';
    }

    public function view(): string
    {
        return 'components.storefront.hero-slider';
    }

    public function pinned(): bool
    {
        return true;
    }

    public function headings(): array
    {
        return [];
    }

    /** Each slide has its own background, edge to edge. */
    public function styles(): array
    {
        return [BlockStyle::TEXT, BlockStyle::TEXT_SIZE, BlockStyle::HIDE_ON];
    }

    public function defaults(): array
    {
        return ['slides' => [[
            'image_url' => null,
            'heading' => 'Welcome to our store',
            'subheading' => 'Discover our latest collection',
            'cta_text' => 'Shop now',
            'cta_link' => '/',
        ]]];
    }

    public function fields(): array
    {
        return [
            ['name' => 'slides', 'label' => 'Slides', 'type' => 'repeater', 'item' => 'Slide', 'fields' => [
                ['name' => 'image_url', 'label' => 'Background image', 'type' => 'image'],
                ['name' => 'heading', 'label' => 'Heading', 'type' => 'text'],
                ['name' => 'subheading', 'label' => 'Subheading', 'type' => 'textarea'],
                ['name' => 'cta_text', 'label' => 'Button label', 'type' => 'text'],
                ['name' => 'cta_link', 'label' => 'Button link', 'type' => 'url'],
            ]],
        ];
    }

    public function rules(): array
    {
        return [
            'slides' => ['nullable', 'array', 'max:20'],
            'slides.*.image_url' => MediaLibrary::urlRules(),
            'slides.*.heading' => ['nullable', 'string', 'max:500'],
            'slides.*.subheading' => ['nullable', 'string', 'max:1000'],
            'slides.*.cta_text' => ['nullable', 'string', 'max:255'],
            'slides.*.cta_link' => ['nullable', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'slides.*.cta_link.regex' => 'Slide links must be a full web address (https://…), a path on your store starting with / (e.g. /pages/about), #anchor, mailto: or tel: link.',
        ];
    }

    public function normalize(array $config): array
    {
        return ['slides' => $this->cleanRows($config['slides'] ?? [], self::KEYS, self::KEYS)];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        return ['slides' => $section->config['slides'] ?? []];
    }

    protected function formMap(): array
    {
        return ['slide_image_url.*' => 'slides.*.image_url', 'slide_cta_link.*' => 'slides.*.cta_link'];
    }

    public function formRules(): array
    {
        $list = ['exclude_unless:section_type,' . $this->type(), 'nullable', 'array'];

        return ['slide_image_url' => $list, 'slide_cta_link' => $list] + parent::formRules();
    }

    public function configFromForm(Request $request): array
    {
        return ['slides' => $this->rowsFromForm($request, [
            'slide_image_url' => 'image_url',
            'slide_heading' => 'heading',
            'slide_subheading' => 'subheading',
            'slide_cta_text' => 'cta_text',
            'slide_cta_link' => 'cta_link',
        ])];
    }
}
