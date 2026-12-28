<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\ThemeNotPurchased;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Theme\Theme;
use App\Services\Theme\ThemePreview;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use App\Services\Theme\ThemeSwitcher;

class ThemeController extends Controller
{
    public function __construct(private ThemeRegistry $themes, private ThemeSwitcher $switcher)
    {
    }

    /** The themes on offer, each drawn in the colors this store would get. */
    public function index(ThemePreview $preview, ThemeSales $sales)
    {
        $tenant = app('tenant');

        return view('client.themes.index', [
            'current' => $this->themes->forStore($tenant),
            'themes' => array_map(fn (Theme $theme) => $this->switcher->preview($tenant, $theme), $this->themes->all()),
            'locked' => $sales->locked($tenant),
            'pages' => $preview->pages(),
        ]);
    }

    /** One of the store's pages in a theme, for the preview frame. Changes nothing. */
    public function preview(ThemePreview $preview, string $theme, string $page)
    {
        return $preview->page($page, $this->find($theme));
    }

    public function update(string $theme)
    {
        $theme = $this->find($theme);

        try {
            $this->switcher->switch(app('tenant'), $theme);
        } catch (ThemeNotPurchased $e) {
            return redirect()->route('client.appearance.themes.index')->with('error', $e->getMessage());
        }

        ActivityLog::log('theme.updated', "Changed the store theme to {$theme->name}", app('tenant'));

        return redirect()->route('client.appearance.themes.index')->with('success', "Your store now uses the {$theme->name} theme.");
    }

    private function find(string $key): Theme
    {
        return $this->themes->find($key) ?? abort(404);
    }
}
