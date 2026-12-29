<?php

namespace App\Services\Builder\Blocks\Regions;

class FooterBottomBlock extends RegionBlock
{
    public function type(): string
    {
        return 'footer_bottom';
    }

    public function label(): string
    {
        return 'Copyright line';
    }

    public function icon(): string
    {
        return 'M4 15h16v4H4zM7 17h5M4 5h16M4 10h16';
    }

    public function view(): string
    {
        return 'storefront.footer.bottom';
    }

    public function region(): string
    {
        return self::FOOTER;
    }

    public function fields(): array
    {
        return [
            ['name' => 'copyright', 'label' => 'Text after ©', 'type' => 'text', 'help' => 'Empty: the year and the name of your store.'],
            ['name' => 'payment_icons', 'label' => 'Payment icons', 'type' => 'select', 'options' => self::SHOW],
        ];
    }

    /** Every footer ends with it. */
    public function essential(): bool
    {
        return true;
    }
}
