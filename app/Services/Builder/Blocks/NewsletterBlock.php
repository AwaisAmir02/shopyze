<?php

namespace App\Services\Builder\Blocks;

use App\Models\StorefrontSection;
use App\Services\Builder\Blocks\Regions\RegionBlock;

/** A field for the email address of whoever wants news from the store. */
class NewsletterBlock extends Block
{
    public function type(): string
    {
        return 'newsletter';
    }

    public function label(): string
    {
        return 'Newsletter signup';
    }

    public function icon(): string
    {
        return 'M4 6h16v12H4zM4 7l8 6 8-6';
    }

    public function view(): string
    {
        return 'components.storefront.newsletter';
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function defaults(): array
    {
        return ['text' => 'Be the first to hear about new products and offers.', 'button_label' => ''];
    }

    public function fields(): array
    {
        return [
            ['name' => 'text', 'label' => 'Text', 'type' => 'textarea'],
            ['name' => 'button_label', 'label' => 'Button (optional)', 'type' => 'text', 'help' => 'Empty: "Subscribe". The addresses are under Newsletter in your dashboard.'],
        ];
    }

    public function rules(): array
    {
        return ['text' => ['nullable', 'string', 'max:500'], 'button_label' => ['nullable', 'string', 'max:40']];
    }

    public function normalize(array $config): array
    {
        return ['text' => trim((string) ($config['text'] ?? '')), 'button_label' => trim((string) ($config['button_label'] ?? ''))];
    }

    public function allowedIn(?string $region): bool
    {
        return $region !== RegionBlock::HEADER;
    }

    public function resolve(StorefrontSection $section): ?array
    {
        return $this->normalize($section->config ?? []);
    }
}
