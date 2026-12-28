<?php

namespace App\Exceptions;

use App\Services\Theme\Theme;
use RuntimeException;

/** A store tried to use a theme that is for sale and that it hasn't bought. The message is for the owner. */
class ThemeNotPurchased extends RuntimeException
{
    public function __construct(Theme $theme)
    {
        parent::__construct("{$theme->name} is a paid theme. Your store needs to buy it before using it.");
    }
}
