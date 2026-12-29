<?php

namespace App\Models;

use App\Services\Sales\ProductType;
use App\Traits\HasThemeKey;

/** The price of a theme (a key of config/themes.php). */
class ThemeListing extends ProductListing
{
    use HasThemeKey;

    public const TYPE = ProductType::Theme;
}
