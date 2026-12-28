<?php

namespace App\Services\Builder\Blocks;

use App\Models\Page;
use App\Models\StorefrontSection;

class SeoBlock extends Block
{
    public function type(): string
    {
        return 'seo_block';
    }

    public function label(): string
    {
        return 'SEO content block';
    }

    public function icon(): string
    {
        return 'M21 21l-5-5m2-5a7 7 0 11-14 0 7 7 0 0114 0z';
    }

    public function view(): string
    {
        return 'components.storefront.seo-block';
    }

    public function headings(): array
    {
        return [];
    }

    /** It shows the homepage's SEO text (Appearance > SEO), so it only belongs there. */
    public function allowedOn(?Page $page): bool
    {
        return $page === null;
    }

    public function normalize(array $config): array
    {
        return [];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        return [];
    }

    public function props(array $resolved, array $context): array
    {
        return ['tenant' => $context['tenant']];
    }
}
