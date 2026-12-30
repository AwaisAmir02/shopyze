<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\CentralDomainNotConfigured;
use App\Exceptions\ExtraStoreRefused;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Services\ExtraStores;
use App\Support\OneTimeSignIn;
use App\Support\TenantUrl;
use Illuminate\Http\Request;

/** "Add a store": one more for the same owner, at the discount for extra stores. Owner only. */
class ExtraStoreController extends Controller
{
    public function create()
    {
        if ($refusal = ExtraStores::refusal(app('tenant'))) {
            return redirect()->route('client.billing')->with('error', $refusal);
        }

        return view('client.stores.create', [
            'plans' => Plan::orderBy('price')->orderBy('id')->get(),
            'discount' => PlatformSetting::extraStoreDiscount(),
            'trialDays' => PlatformSetting::trialDays(),
        ]);
    }

    public function store(Request $request, ExtraStores $stores)
    {
        $data = $request->validate([
            'store_name' => 'required|string|max:255',
            'plan_id' => 'required|integer|exists:plans,id',
        ], ['plan_id.required' => 'Choose a plan.']);

        try {
            [$store, $owner] = $stores->add(app('tenant'), $request->user('client'), $data['store_name'], Plan::findOrFail($data['plan_id']));
        } catch (ExtraStoreRefused $e) {
            return redirect()->route('client.billing')->with('error', $e->getMessage());
        } catch (CentralDomainNotConfigured $e) {
            // Nothing was created.
            report($e);
            return back()->withInput()->withErrors(['store_name' => 'Adding a store is temporarily unavailable. Please contact support.']);
        }

        // Signed in already, on the new store's own address.
        return redirect()->away(OneTimeSignIn::url($store, $owner, 'client.dashboard', [],
            "{$store->name} is ready. Its address is " . TenantUrl::primaryHost($store) . '. You can change it under Settings → Store address.'));
    }
}
