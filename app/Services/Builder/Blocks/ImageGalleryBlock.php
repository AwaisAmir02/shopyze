<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;
use App\Services\Builder\Blocks\Concerns\HasRows;
use App\Services\Media\MediaLibrary;
use Illuminate\Http\Request;

class ImageGalleryBlock extends Block
{
    use HasRows;

    public function type(): string
    {
        return 'image_gallery';
    }

    public function label(): string
    {
        return 'Image gallery';
    }

    public function icon(): string
    {
        return 'M4 8h12v12H4zM8 8V4h12v12h-4';
    }

    public function view(): string
    {
        return 'components.storefront.image-gallery';
    }

    /** Its layout has a fixed alignment. */
    public function styles(): array
    {
        return [BlockStyle::BACKGROUND, BlockStyle::TEXT, BlockStyle::PADDING];
    }

    public function defaults(): array
    {
        return ['images' => []];
    }

    public function fields(): array
    {
        return [
            ['name' => 'images', 'label' => 'Images', 'type' => 'repeater', 'item' => 'Image', 'fields' => [
                ['name' => 'image_url', 'label' => 'Image', 'type' => 'image'],
                ['name' => 'caption', 'label' => 'Caption (optional)', 'type' => 'text'],
            ]],
        ];
    }

    public function rules(): array
    {
        return [
            'images' => ['nullable', 'array', 'max:60'],
            'images.*.image_url' => MediaLibrary::urlRules(),
            'images.*.caption' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function normalize(array $config): array
    {
        return ['images' => $this->cleanRows($config['images'] ?? [], ['image_url', 'caption'], ['image_url'])];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        return ['images' => $section->config['images'] ?? []];
    }

    protected function formMap(): array
    {
        return ['gallery_image_url.*' => 'images.*.image_url'];
    }

    public function formRules(): array
    {
        return ['gallery_image_url' => ['exclude_unless:section_type,' . $this->type(), 'nullable', 'array']] + parent::formRules();
    }

    public function configFromForm(Request $request): array
    {
        return ['images' => $this->rowsFromForm($request, ['gallery_image_url' => 'image_url', 'gallery_caption' => 'caption'])];
    }
}
