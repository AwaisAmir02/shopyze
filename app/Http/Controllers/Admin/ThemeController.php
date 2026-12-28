<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** What each storefront theme costs, and whether it is for sale. */
class ThemeController extends Controller
{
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

        // One error bag per theme: every theme has its own form on the screen.
        $data = $request->validateWithBag($theme->key, [
            'is_for_sale' => 'required|boolean',
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99', Rule::when($request->boolean('is_for_sale'), 'gt:0')],
        ], ['price.gt' => 'A theme for sale needs a price above 0.']);

        $this->sales->list($theme, $data['price'], $request->boolean('is_for_sale'));
        $listing = $this->sales->listings()[$theme->key];

        ActivityLog::log('theme.listing_updated', "Set the {$theme->name} theme to " . ($listing->is_for_sale ? "for sale at {$listing->formattedPrice()}" : 'free'));

        return redirect()->route('admin.themes.index')->with('success', $listing->is_for_sale
            ? "{$theme->name} is now for sale at {$listing->formattedPrice()}."
            : "{$theme->name} is free for every store.");
    }
}
