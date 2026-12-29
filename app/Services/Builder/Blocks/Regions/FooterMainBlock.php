<?php

namespace App\Services\Builder\Blocks\Regions;

class FooterMainBlock extends RegionBlock
{
    public function type(): string
    {
        return 'footer_main';
    }

    public function label(): string
    {
        return 'Store info and links';
    }

    public function icon(): string
    {
        return 'M4 5h6v14H4zM13 6h7M13 10h7M13 14h5';
    }

    public function view(): string
    {
        return 'storefront.footer.main';
    }

    public function region(): string
    {
        return self::FOOTER;
    }

    public function fields(): array
    {
        return [
            ['name' => 'about', 'label' => 'About your store', 'type' => 'textarea', 'max' => 1000, 'help' => 'Empty: the text from Appearance → Footer. The links come from Navigation → Footer menu.'],
            ['name' => 'social', 'label' => 'Social media icons', 'type' => 'select', 'options' => self::SHOW],
        ];
    }
}
