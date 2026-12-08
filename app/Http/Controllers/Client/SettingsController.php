<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    /**
     * Show general, shipping, and tax configurations for the tenant.
     */
    public function index()
    {
        $shippingMethods = ShippingMethod::all();
        $taxSettings = TaxSetting::all();
        $domains = app('tenant')->domains()->orderByRaw("type = 'custom'")->orderBy('id')->get();
        $isOwner = (bool) auth('client')->user()?->hasRole('Owner');

        return view('client.settings.index', compact('shippingMethods', 'taxSettings', 'domains', 'isOwner'));
    }

    /**
     * Update/Create shipping and tax configurations.
     */
    public function update(Request $request)
    {
        $request->validate([
            // Shipping methods
            'shipping_names' => 'required|array',
            'shipping_costs' => 'required|array',
            'shipping_days' => 'required|array',
            // Tax rates
            'tax_countries' => 'required|array',
            'tax_rates' => 'required|array',
        ]);

        DB::transaction(function() use ($request) {
            // 1. Sync Shipping Methods (Delete and recreate)
            ShippingMethod::query()->delete();

            $names = $request->input('shipping_names');
            $costs = $request->input('shipping_costs');
            $days = $request->input('shipping_days');

            foreach ($names as $index => $name) {
                if (!empty(trim($name)) && isset($costs[$index])) {
                    ShippingMethod::create([
                        'name' => $name,
                        'cost' => $costs[$index],
                        'estimated_days' => $days[$index] ?? '3-5 days',
                    ]);
                }
            }

            // 2. Sync Tax Settings (Delete and recreate)
            TaxSetting::query()->delete();

            $countries = $request->input('tax_countries');
            $rates = $request->input('tax_rates');

            foreach ($countries as $index => $country) {
                if (!empty(trim($country)) && isset($rates[$index])) {
                    TaxSetting::create([
                        'country_code' => strtoupper(trim($country)),
                        'rate_percentage' => $rates[$index],
                        'is_active' => true,
                    ]);
                }
            }
        });

        return redirect()->route('client.settings.index')->with('success', 'Store configuration settings updated.');
    }
}
