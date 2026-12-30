<?php

namespace App\Services\Theme;

use App\Http\Controllers\Storefront\CatalogController;
use App\Models\Product;
use App\Models\StockLevel;
use App\Services\Storefront\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** The store's real pages in a theme it isn't using, for the owner's Themes screen. */
class ThemePreview
{
    public const PAGES = ['home' => 'Homepage', 'product' => 'Product page', 'cart' => 'Cart'];

    public function __construct(
        private ThemeSwitcher $switcher,
        private CatalogController $catalog,
        private Seo $seo,
    ) {
    }

    /** @return array<string, string> the pages this store has something to show on */
    public function pages(): array
    {
        return $this->products()->exists() ? self::PAGES : array_diff_key(self::PAGES, ['product' => true]);
    }

    public function page(string $page, Theme $theme): View
    {
        $view = match ($page) {
            'home' => $this->catalog->index(new Request()),
            'product' => $this->catalog->show($this->products()->firstOrFail()->slug),
            'cart' => $this->cart(),
        };
        $this->seo->noindex();

        return $view->with('theme', $this->switcher->preview(app('tenant'), $theme));
    }

    /** A cart with some of the store's products; the shopper's own cart isn't used or changed. */
    private function cart(): View
    {
        $cart = $this->products()->with('images')->take(2)->get()->mapWithKeys(fn (Product $product) => [
            "{$product->id}_none" => [
                'product_id' => $product->id,
                'variant_id' => null,
                'name' => $product->name,
                'variant_name' => null,
                'price' => $product->price,
                'qty' => 1,
                'image' => $product->images->first()?->path,
            ],
        ])->all();

        return view('storefront.cart.index', ['cart' => $cart, 'subtotal' => array_sum(array_column($cart, 'price'))]);
    }

    /** In stock first: that is the page with the Add to Cart button. */
    private function products()
    {
        return Product::where('status', 'active')->orderByDesc(StockLevel::ofEachProduct('qty > 0'))->orderBy('id');
    }
}
