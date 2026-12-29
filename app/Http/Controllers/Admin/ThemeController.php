<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesPrice;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use Illuminate\Http\Request;

/** What each storefront theme costs, and whether it is for sale. */
class ThemeController extends Controller
{
    use ValidatesPrice;

    public function __construct(private ThemeRegistry $themes, private ThemeSales $sales)
    {
    }

    public function index()
    {
        return view('admin.themes.index', [
            'themes' => $this->themes->all(),
            'listings' => $this->sales->listings(),
            'sales' => $this->sales,
        ]);
    }

    public function update(Request $request, string $theme)
    {
        $theme = $this->themes->find($theme) ?? abort(404);
        abort_unless($this->sales->canSell($theme), 403, "{$theme->name} is always free.");

        $data = $this->validatePrice($request, $theme->key, 'theme');

        $this->sales->list($theme, $data['price'], $data['is_for_sale']);
        $listing = $this->sales->listings()[$theme->key];

        ActivityLog::log('theme.listing_updated', "Set the {$theme->name} theme to " . ($listing->is_for_sale ? "for sale at {$listing->formattedPrice()}" : 'free'));

        return redirect()->route('admin.themes.index')->with('success', $listing->is_for_sale
            ? "{$theme->name} is now for sale at {$listing->formattedPrice()}."
            : "{$theme->name} is free for every store.");
    }
}
