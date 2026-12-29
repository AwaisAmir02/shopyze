<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesPrice;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Plugins\PluginRegistry;
use App\Plugins\PluginSales;
use Illuminate\Http\Request;

/** What each paid plugin costs, and whether it is for sale. */
class PluginController extends Controller
{
    use ValidatesPrice;

    public function __construct(private PluginRegistry $plugins, private PluginSales $sales)
    {
    }

    public function index()
    {
        return view('admin.plugins.index', ['plugins' => $this->plugins->all(), 'listings' => $this->sales->listings()]);
    }

    public function update(Request $request, string $plugin)
    {
        $plugin = $this->plugins->find($plugin) ?? abort(404);
        abort_unless($plugin->isPaid(), 403, "{$plugin->name()} is always free.");
        $data = $this->validatePrice($request, $plugin->key(), 'plugin');

        $this->sales->list($plugin, $data['price'], $data['is_for_sale']);
        $listing = $this->sales->listings()[$plugin->key()];

        ActivityLog::log('plugin.listing_updated', $listing->is_for_sale
            ? "Set the {$plugin->name()} plugin to for sale at {$listing->formattedPrice()}"
            : "Took the {$plugin->name()} plugin off sale");

        return redirect()->route('admin.plugins.index')->with('success', $listing->is_for_sale
            ? "{$plugin->name()} is now for sale at {$listing->formattedPrice()}."
            : "{$plugin->name()} is not for sale. Stores that own it keep it.");
    }
}
