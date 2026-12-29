<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Plugins\Plugin;
use App\Plugins\PluginRegistry;
use App\Plugins\StorePlugins;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** The owner's Plugins screen: turn plugins on or off and edit their settings. */
class PluginController extends Controller
{
    public function __construct(private PluginRegistry $registry, private StorePlugins $store)
    {
    }

    public function index()
    {
        return view('client.plugins.index', ['plugins' => $this->registry->all(), 'store' => $this->store]);
    }

    public function toggle(Request $request, string $plugin)
    {
        $plugin = $this->find($plugin);
        $on = (bool) $request->validate(['on' => 'required|boolean'])['on'];

        if ($on !== $this->store->isOn($plugin)) {
            $this->store->turn($plugin, $on);
            ActivityLog::log($on ? 'plugin.enabled' : 'plugin.disabled', "Turned {$plugin->name()} " . ($on ? 'on' : 'off'), app('tenant'));
        }

        return redirect()->route('client.plugins.index')->with('success', "{$plugin->name()} is " . ($on ? 'on.' : 'off.'));
    }

    public function edit(string $plugin)
    {
        $plugin = $this->findWithSettings($plugin);

        return view('client.plugins.edit', ['plugin' => $plugin, 'settings' => $this->store->settings($plugin)]);
    }

    public function update(Request $request, string $plugin)
    {
        $plugin = $this->findWithSettings($plugin);
        $input = $plugin->prepare($request->only(array_keys($plugin->defaults())));

        $this->store->saveSettings($plugin, Validator::validate($input, $plugin->rules(), $plugin->messages()));
        ActivityLog::log('plugin.updated', "Updated the {$plugin->name()} settings", app('tenant'));

        return redirect()->route('client.plugins.edit', $plugin->key())->with('success', 'Settings saved.');
    }

    private function find(string $key): Plugin
    {
        return $this->registry->find($key) ?? abort(404);
    }

    /** The settings screen is there only while the plugin is on. */
    private function findWithSettings(string $key): Plugin
    {
        $plugin = $this->find($key);
        abort_unless($plugin->settingsView() && $this->store->isOn($plugin), 404);

        return $plugin;
    }
}
