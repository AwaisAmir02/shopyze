<?php

namespace App\Services\Builder\Blocks\Regions;

use App\Models\StorefrontSection;

class OfferStripBlock extends RegionBlock
{
    public function type(): string
    {
        return 'header_offer';
    }

    public function label(): string
    {
        return 'Offer strip';
    }

    public function icon(): string
    {
        return 'M3 9h18v6H3zM7 12h2M11 12h2M15 12h2';
    }

    public function view(): string
    {
        return 'storefront.header.offer';
    }

    public function region(): string
    {
        return self::HEADER;
    }

    public function fields(): array
    {
        return [
            ['name' => 'text', 'label' => 'Moving text', 'type' => 'text', 'help' => 'Empty: the text from Appearance → Offer Strip.'],
        ];
    }

    public function shownByDefault(): bool
    {
        return app('tenant')->offer_marquee_enabled && app('tenant')->offer_marquee_text;
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $data = parent::resolve($section);

        return filled($data['part']['text'] ?: app('tenant')->offer_marquee_text) ? $data : null;
    }
}
