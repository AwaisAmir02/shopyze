<?php

namespace App\Services\Sales;

use App\Plugins\PluginCheckout;
use App\Plugins\PluginSales;
use App\Services\Theme\ThemeCheckout;
use App\Services\Theme\ThemeSales;

/** What a store can buy from GetShopyze: the product_type of listings and purchases. */
enum ProductType: string
{
    case Theme = 'theme';
    case Plugin = 'plugin';

    public function sales(): ProductSales
    {
        return app(match ($this) {
            self::Theme => ThemeSales::class,
            self::Plugin => PluginSales::class,
        });
    }

    public function checkout(): ProductCheckout
    {
        return app(match ($this) {
            self::Theme => ThemeCheckout::class,
            self::Plugin => PluginCheckout::class,
        });
    }
}
