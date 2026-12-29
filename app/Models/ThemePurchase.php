<?php

namespace App\Models;

use App\Services\Sales\ProductType;
use App\Traits\HasThemeKey;

/** A store's purchase of a theme. */
class ThemePurchase extends Purchase
{
    use HasThemeKey;

    public const TYPE = ProductType::Theme;
}
