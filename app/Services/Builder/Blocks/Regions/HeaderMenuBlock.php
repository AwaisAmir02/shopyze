<?php

namespace App\Services\Builder\Blocks\Regions;

class HeaderMenuBlock extends RegionBlock
{
    public function type(): string
    {
        return 'header_menu';
    }

    public function label(): string
    {
        return 'Menu bar';
    }

    public function icon(): string
    {
        return 'M4 6h16M4 12h10M4 18h16';
    }

    public function view(): string
    {
        return 'storefront.header.menu';
    }

    public function region(): string
    {
        return self::HEADER;
    }

    public function fields(): array
    {
        return [
            ['name' => 'badge', 'label' => 'Note on the right', 'type' => 'select', 'options' => self::SHOW, 'help' => 'Only on wide screens.'],
            ['name' => 'badge_text', 'label' => 'Text of the note', 'type' => 'text', 'max' => 60, 'help' => 'Empty: the first trust badge of your store. The links come from Navigation → Header menu.'],
        ];
    }
}
