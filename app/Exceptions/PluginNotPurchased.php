<?php

namespace App\Exceptions;

use App\Plugins\Plugin;
use RuntimeException;

/** A store tried to turn on a paid plugin that it hasn't bought. The message is for the owner. */
class PluginNotPurchased extends RuntimeException
{
    public function __construct(Plugin $plugin)
    {
        parent::__construct("{$plugin->name()} is a paid plugin. Your store needs to buy it before turning it on.");
    }
}
