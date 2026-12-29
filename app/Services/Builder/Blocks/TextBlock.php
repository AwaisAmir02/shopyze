<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Support\RichText;

class TextBlock extends Block
{
    public function type(): string
    {
        return 'text_block';
    }

    public function label(): string
    {
        return 'Text (rich text)';
    }

    public function icon(): string
    {
        return 'M4 6h16M4 10h16M4 14h10M4 18h7';
    }

    public function view(): string
    {
        return 'components.storefront.text-block';
    }

    public function defaults(): array
    {
        return ['html' => ''];
    }

    public function fields(): array
    {
        return [['name' => 'html', 'label' => 'Text', 'type' => 'richtext']];
    }

    public function rules(): array
    {
        return ['html' => ['nullable', 'string', 'max:' . RichText::MAX_LENGTH]];
    }

    public function normalize(array $config): array
    {
        return ['html' => RichText::sanitize($config['html'] ?? '')];
    }

    public function allowedIn(?string $region): bool
    {
        return true;
    }

    public function resolve(StorefrontSection $section): ?array
    {
        // Sanitized on save too; again here so rows written by any other
        // path (seeders, imports, older code) are safe to print raw.
        $html = RichText::sanitize($section->config['html'] ?? '');

        return RichText::isBlank($html) ? null : ['html' => $html];
    }

    protected function formMap(): array
    {
        return ['text_block_html' => 'html'];
    }
}
