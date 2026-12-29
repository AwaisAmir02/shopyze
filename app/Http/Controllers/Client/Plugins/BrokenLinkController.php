<?php

namespace App\Http\Controllers\Client\Plugins;

use App\Http\Controllers\Controller;
use App\Models\SeoBrokenLink;
use App\Plugins\PluginRegistry;

/** SEO Tools: the addresses visitors asked for that have no page, most used first. */
class BrokenLinkController extends Controller
{
    public function index(PluginRegistry $plugins)
    {
        return view('plugins.seo-tools.broken-links.index', [
            'plugin' => $plugins->find('seo-tools'),
            'links' => SeoBrokenLink::orderByDesc('hits')->orderByDesc('last_seen_at')->orderByDesc('id')->paginate(25),
        ]);
    }

    public function destroy(int $link)
    {
        SeoBrokenLink::findOrFail($link)->delete();

        return back()->with('success', 'Removed from the list.');
    }

    public function clear()
    {
        SeoBrokenLink::query()->delete();

        return redirect()->route('client.plugins.seo-tools.broken-links.index')->with('success', 'The list is empty now.');
    }
}
