<?php

namespace App\Models;

use App\Services\Sales\ProductType;

/** A store's purchase of a plugin. Whether it is on, and its settings, are in TenantPlugin. */
class PluginPurchase extends Purchase
{
    public const TYPE = ProductType::Plugin;
}
