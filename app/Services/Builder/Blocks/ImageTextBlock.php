<?php

namespace App\Services\Builder\Blocks;

use App\Models\MenuItem;
use App\Models\StorefrontSection;
use App\Services\Media\MediaLibrary;
use App\Support\RichText;

class ImageTextBlock extends Block
{
    public function type(): string
    {
        return 'image_text';
    }

    public function label(): string
    {
        return 'Image with text';
    }

    public function icon(): string
    {
        return 'M3 6h8v12H3zM14 8h7M14 12h7M14 16h4';
    }

    public function view(): string
    {
        return 'components.storefront.image-text';
    }

    public function defaults(): array
    {
        return ['image_url' => '', 'alt' => '', 'html' => '', 'button_label' => '', 'button_url' => '', 'image_position' => 'left'];
    }

    public function fields(): array
    {
        return [
            ['name' => 'image_url', 'label' => 'Image', 'type' => 'image'],
            ['name' => 'alt', 'label' => 'Image description (alt text)', 'type' => 'text', 'help' => 'What the image shows, for screen readers.'],
            ['name' => 'image_position', 'label' => 'Image position', 'type' => 'select', 'options' => ['left' => 'Image on the left', 'right' => 'Image on the right']],
            ['name' => 'html', 'label' => 'Text', 'type' => 'richtext'],
            ['name' => 'button_label', 'label' => 'Button label (optional)', 'type' => 'text'],
            ['name' => 'button_url', 'label' => 'Button link', 'type' => 'url'],
        ];
    }

    public function rules(): array
    {
        return [
            'image_url' => ['required', ...MediaLibrary::urlRules()],
            'alt' => ['nullable', 'string', 'max:255'],
            'html' => ['nullable', 'string', 'max:' . RichText::MAX_LENGTH],
            'button_label' => ['nullable', 'string', 'max:60', 'required_with:button_url'],
            'button_url' => ['nullable', 'string', 'max:2048', 'regex:' . MenuItem::URL_PATTERN, 'required_with:button_label'],
            'image_position' => ['required', 'in:left,right'],
        ];
    }

    public function messages(): array
    {
        return [
            'image_url.required' => 'Choose an image for the image-with-text section.',
            'button_label.required_with' => 'Give the button a label, or clear its link.',
            'button_url.required_with' => 'Give the button a link, or clear its label.',
            'button_url.regex' => 'The button link must be a full web address (https://…), a path on your store starting with / (e.g. /pages/about), #anchor, mailto: or tel: link.',
        ];
    }

    public function normalize(array $config): array
    {
        return [
            'image_url' => trim((string) ($config['image_url'] ?? '')),
            'alt' => trim((string) ($config['alt'] ?? '')),
            'html' => RichText::sanitize($config['html'] ?? ''),
            'button_label' => trim((string) ($config['button_label'] ?? '')),
            'button_url' => trim((string) ($config['button_url'] ?? '')),
            'image_position' => ($config['image_position'] ?? 'left') === 'right' ? 'right' : 'left',
        ];
    }

    /** Null when there is nothing to show (no image, text or heading). */
    public function resolve(StorefrontSection $section): ?array
    {
        $config = $section->config ?? [];
        $html = RichText::sanitize($config['html'] ?? '');
        $html = RichText::isBlank($html) ? '' : $html;
        $image = (string) ($config['image_url'] ?? '');
        $buttonUrl = (string) ($config['button_url'] ?? '');
        $buttonLabel = (string) ($config['button_label'] ?? '');

        if ($image === '' && $html === '' && ! $section->title) {
            return null;
        }

        return [
            'image_url' => $image,
            'alt' => (string) ($config['alt'] ?? ''),
            'html' => $html,
            'image_position' => ($config['image_position'] ?? 'left') === 'right' ? 'right' : 'left',
            // Re-checked here so a stored javascript: link can never render.
            'button' => $buttonLabel !== '' && preg_match(MenuItem::URL_PATTERN, $buttonUrl)
                ? ['label' => $buttonLabel, 'url' => $buttonUrl]
                : null,
        ];
    }

    public function props(array $resolved, array $context): array
    {
        return ['title' => $resolved['title'], 'subtitle' => $resolved['subtitle'], 'data' => $resolved['data']];
    }

    protected function formMap(): array
    {
        return [
            'image_text_image' => 'image_url',
            'image_text_alt' => 'alt',
            'image_text_html' => 'html',
            'image_text_button_label' => 'button_label',
            'image_text_button_url' => 'button_url',
            'image_text_position' => 'image_position',
        ];
    }
}
