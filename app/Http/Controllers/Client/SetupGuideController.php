<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Theme\Theme;
use App\Services\Theme\ThemeSwitcher;
use App\Support\SetupGuide;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The first steps of a new store: choosing its look, and the list on the dashboard. */
class SetupGuideController extends Controller
{
    public function look(SetupGuide $guide, ThemeSwitcher $switcher)
    {
        $store = app('tenant');
        if ($store->look_chosen_at !== null) {
            return redirect()->route('client.dashboard');
        }

        return view('client.setup.look', ['themes' => array_map(fn (Theme $theme) => $switcher->preview($store, $theme), $guide->looks($store))]);
    }

    /** With a theme: use it. Without: skipped, the store keeps the look it has. */
    public function choose(Request $request, SetupGuide $guide, ThemeSwitcher $switcher): RedirectResponse
    {
        $store = app('tenant');
        $key = $request->validate(['theme' => 'nullable|string'])['theme'] ?? null;
        $theme = $key === null ? null : ($guide->looks($store)[$key] ?? abort(404));
        if ($theme) {
            $switcher->switch($store, $theme);
            ActivityLog::log('theme.updated', "Chose the {$theme->name} theme for the new store", $store);
        }
        $store->forceFill(['look_chosen_at' => now()])->save();

        return redirect()->route('client.dashboard')->with('success', $theme
            ? "Your store starts with the {$theme->name} theme. You can change it at any time under Appearance." : 'You can choose a theme at any time under Appearance.');
    }

    /** Hide the list on the dashboard, or bring it back. */
    public function hide(Request $request): RedirectResponse
    {
        $hidden = $request->validate(['hidden' => 'required|boolean'])['hidden'];
        app('tenant')->forceFill(['setup_hidden_at' => $hidden ? now() : null])->save();

        return redirect()->route('client.dashboard');
    }
}
