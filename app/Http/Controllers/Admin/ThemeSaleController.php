<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RefundRefused;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Tenant;
use App\Models\ThemePurchase;
use App\Services\Theme\ThemeCheckout;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use Illuminate\Http\Request;
use Throwable;

/** What the themes earned, refunds, and giving a store a theme for free. */
class ThemeSaleController extends Controller
{
    public function __construct(private ThemeRegistry $themes, private ThemeSales $sales)
    {
    }

    public function index()
    {
        $purchases = ThemePurchase::with('tenant')->latest('id')->paginate(20);

        return view('admin.themes.sales', [
            'themes' => $this->themes->all(),
            'totals' => $this->sales->totals(),
            'forSale' => array_filter($this->sales->listings(), fn ($listing) => $listing->is_for_sale),
            'purchases' => $purchases,
            'paidTwice' => $this->sales->paidTwice($purchases->pluck('tenant_id')->filter()->all()),
            'stores' => Tenant::orderBy('name')->get(['name', 'slug']),
        ]);
    }

    public function refund(ThemeCheckout $checkout, ThemePurchase $purchase)
    {
        $theme = $this->themes->find($purchase->theme_key)?->name ?? $purchase->theme_key;
        $before = $purchase->tenant?->theme;

        try {
            $checkout->refund($purchase);
        } catch (RefundRefused $e) {
            return $this->back('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'The refund could not be completed. Please try again: the payment is checked first, so it is never refunded twice.');
        }

        $switched = $before !== null && $before !== $purchase->tenant()->value('theme');

        return $this->back('success', "Refunded {$purchase->formattedPrice()} for {$theme} to {$purchase->tenant_slug}."
            . ($switched ? ' The store is back on the ' . $this->themes->default()->name . ' theme.' : ''));
    }

    public function grant(Request $request)
    {
        $data = $request->validate([
            'store' => 'required|string|exists:tenants,slug',
            'theme' => 'required|string',
        ], ['store.exists' => 'There is no store with this address.']);
        $theme = $this->themes->find($data['theme']) ?? abort(404);
        $store = Tenant::where('slug', $data['store'])->firstOrFail();

        $purchase = $this->sales->grant($store, $theme);
        if (! $purchase) {
            return $this->back('error', "{$store->name} can already use the {$theme->name} theme.");
        }
        ActivityLog::log('theme.granted', "Gave the {$theme->name} theme to \"{$store->name}\" for free", $purchase, null, $store->id);

        return $this->back('success', "{$store->name} can now use the {$theme->name} theme for free.");
    }

    private function back(string $level, string $message)
    {
        return redirect()->route('admin.themes.sales')->with($level, $message);
    }
}
