<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Search;
use Illuminate\Http\Request;

/** What the search boxes of the storefront show while typing (resources/js/live-search.js). */
class SearchController extends Controller
{
    private const PRODUCTS = 6;

    private const CATEGORIES = 3;

    public function __invoke(Request $request)
    {
        $text = $request->query('q');
        $text = is_string($text) ? trim(mb_substr($text, 0, 100)) : '';
        abort_if(mb_strlen($text) < 2, 422);

        // A name that starts with it comes first.
        $order = ['name LIKE ? DESC, name, id', [substr(Search::contains($text), 1)]];

        return response()->view('storefront.partials.search-suggestions', [
            'text' => $text,
            'products' => Product::where('status', 'active')->search($text)->with('images')->orderByRaw(...$order)->limit(self::PRODUCTS)->get(),
            'categories' => Category::with('parent')->where('name', 'like', Search::contains($text))->orderByRaw(...$order)->limit(self::CATEGORIES)->get(),
        ])->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'no-store');
    }
}
