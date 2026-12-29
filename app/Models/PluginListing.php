<?php

namespace App\Models;

use App\Services\Sales\ProductType;

/** The price of a paid plugin (a key of App\Plugins\PluginRegistry). */
class PluginListing extends ProductListing
{
    public const TYPE = ProductType::Plugin;
}
