<?php

namespace App\Http\Controllers\Client\Plugins;

use App\Http\Controllers\Controller;
use App\Plugins\PluginRegistry;
use App\Plugins\SeoTools\Checkup;

/** SEO Tools: what the owner can improve, each with a link to the screen that fixes it. */
class SeoCheckupController extends Controller
{
    /** Listed per check; fixing some brings up the rest. */
    private const SHOWN = 25;

    public function __invoke(Checkup $checkup, PluginRegistry $plugins)
    {
        return view('plugins.seo-tools.checkup.index', [
            'plugin' => $plugins->find('seo-tools'),
            'findings' => $checkup->run(),
            'shown' => self::SHOWN,
        ]);
    }
}
