<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\ThemeNotPurchased;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ThemePurchase;
use App\Services\Payments\PaymentStatus;
use App\Services\Theme\Theme;
use App\Services\Theme\ThemeCheckout;
use App\Services\Theme\ThemePreview;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use App\Services\Theme\ThemeSwitcher;
use Throwable;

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
            'purchases' => ThemePurchase::latest('id')->get(),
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
            return $this->back('error', $e->getMessage());
        }

        ActivityLog::log('theme.updated', "Changed the store theme to {$theme->name}", app('tenant'));

        return $this->back('success', "Your store now uses the {$theme->name} theme.");
    }

    /** Send the owner to the payment gateway. */
    public function buy(ThemeSales $sales, ThemeCheckout $checkout, string $theme)
    {
        $theme = $this->find($theme);
        $tenant = app('tenant');

        try {
            // They may have paid already, in another tab or with the confirmation still on its way.
            ThemePurchase::where('product_key', $theme->key)->open()->latest('id')->take(3)->get()
                ->each(fn (ThemePurchase $purchase) => $checkout->confirm($purchase));

            $listing = $sales->locked($tenant)[$theme->key] ?? null;
            if (! $listing) {
                return $this->back('success', "You can already use the {$theme->name} theme.");
            }

            return redirect()->away($checkout->start($tenant, $theme, $listing,
                fn (ThemePurchase $purchase) => route('client.appearance.themes.return', $purchase->id)));
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'The payment could not be started. Please try again later.');
        }
    }

    /** Back from the gateway. Nothing in the address counts: the gateway is asked whether it was paid. */
    public function return(ThemeCheckout $checkout, int $purchase)
    {
        $purchase = ThemePurchase::findOrFail($purchase);
        $name = $this->themes->find($purchase->theme_key)?->name ?? $purchase->theme_key;

        try {
            $status = $checkout->confirm($purchase);
        } catch (Throwable $e) {
            report($e);
            $status = PaymentStatus::Pending;
        }

        return match ($status) {
            PaymentStatus::Paid => $this->back('success', "The {$name} theme is yours. Choose \"Use this theme\" to put it on your store."),
            PaymentStatus::Pending => $this->back('info', "The payment for the {$name} theme is not confirmed yet. If you paid, you can use the theme as soon as it is. If you left without paying, you can buy it again."),
            PaymentStatus::Failed => $this->back('error', "The payment for the {$name} theme did not go through. You can try again."),
            PaymentStatus::Refunded => $this->back('error', "The payment for the {$name} theme was refunded."),
        };
    }

    private function back(string $level, string $message)
    {
        return redirect()->route('client.appearance.themes.index')->with($level, $message);
    }

    private function find(string $key): Theme
    {
        return $this->themes->find($key) ?? abort(404);
    }
}
