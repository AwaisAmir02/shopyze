<?php

namespace App\Services\Builder\Blocks\Regions;

class HeaderMainBlock extends RegionBlock
{
    public function type(): string
    {
        return 'header_main';
    }

    public function label(): string
    {
        return 'Logo, search and icons';
    }

    public function icon(): string
    {
        return 'M4 6h16v12H4zM7 9h3v3H7zM13 10.5h4';
    }

    public function view(): string
    {
        return 'storefront.header.main';
    }

    public function region(): string
    {
        return self::HEADER;
    }

    public function fields(): array
    {
        return [
            ['name' => 'logo_size', 'label' => 'Logo size', 'type' => 'select', 'options' => ['normal' => 'Normal', 'small' => 'Small', 'large' => 'Large']],
            ['name' => 'search', 'label' => 'Search box', 'type' => 'select', 'options' => self::SHOW],
            ['name' => 'search_text', 'label' => 'Text in the search box', 'type' => 'text', 'max' => 60, 'help' => 'Empty: the standard text.'],
            ['name' => 'wishlist', 'label' => 'Wishlist icon', 'type' => 'select', 'options' => self::SHOW],
        ];
    }

    /** The logo and the way to the bag: a store can't do without. */
    public function essential(): bool
    {
        return true;
    }
}
