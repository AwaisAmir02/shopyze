<?php

namespace App\Services\Builder\Blocks;

use App\Models\MenuItem;
use App\Models\StorefrontSection;
use App\Services\Media\MediaLibrary;

class ImageBlock extends Block
{
    public const WIDTHS = ['full' => 'Full width', 'large' => 'Large', 'medium' => 'Medium', 'small' => 'Small'];

    public function type(): string
    {
        return 'image';
    }

    public function label(): string
    {
        return 'Image';
    }

    public function icon(): string
    {
        return 'M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4M15 9h.01';
    }

    public function view(): string
    {
        return 'components.storefront.image';
    }

    public function headings(): array
    {
        return [];
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function defaults(): array
    {
        return ['image_url' => '', 'alt' => '', 'caption' => '', 'link_url' => '', 'width' => 'full'];
    }

    public function fields(): array
    {
        return [
            ['name' => 'image_url', 'label' => 'Image', 'type' => 'image'],
            ['name' => 'alt', 'label' => 'Image description (alt text)', 'type' => 'text', 'help' => 'What the image shows, for screen readers.'],
            ['name' => 'caption', 'label' => 'Caption (optional)', 'type' => 'text'],
            ['name' => 'link_url', 'label' => 'Link (optional)', 'type' => 'url'],
            ['name' => 'width', 'label' => 'Size', 'type' => 'select', 'options' => self::WIDTHS],
        ];
    }

    public function rules(): array
    {
        return [
            'image_url' => ['required', ...MediaLibrary::urlRules()],
            'alt' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
            'link_url' => ['nullable', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN],
            'width' => ['required', 'in:' . implode(',', array_keys(self::WIDTHS))],
        ];
    }

    public function messages(): array
    {
        return [
            'image_url.required' => 'Choose an image.',
            'link_url.regex' => 'The link must be a full web address (https://…), a path on your store starting with / (e.g. /pages/about), #anchor, mailto: or tel: link.',
        ];
    }

    public function normalize(array $config): array
    {
        return [
            'image_url' => trim((string) ($config['image_url'] ?? '')),
            'alt' => trim((string) ($config['alt'] ?? '')),
            'caption' => trim((string) ($config['caption'] ?? '')),
            'link_url' => trim((string) ($config['link_url'] ?? '')),
            'width' => isset(self::WIDTHS[$config['width'] ?? '']) ? $config['width'] : 'full',
        ];
    }

    public function allowedIn(?string $region): bool
    {
        return true;
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $data = $this->normalize($section->config ?? []);
        if ($data['image_url'] === '') {
            return null;
        }
        // Re-checked here so a stored javascript: link can never render.
        if (! preg_match(MenuItem::URL_PATTERN, $data['link_url'])) {
            $data['link_url'] = '';
        }

        return $data;
    }
}
