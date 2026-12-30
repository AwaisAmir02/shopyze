<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\OneTimeSignIn;

/**
 * From one store of an organization to another, by its owner. Each store has
 * its own address and its own sign-in there, so they are signed in on the way.
 */
class StoreSwitchController extends Controller
{
    public function __invoke(int $store)
    {
        $organization = app('tenant')->organization ?? abort(404);
        $store = $organization->tenants()->findOrFail($store);
        $owner = $organization->owners()->where('tenant_id', $store->id)->firstOrFail();

        // A store that isn't active has no other page than Billing.
        return redirect()->away(OneTimeSignIn::url($store, $owner, $store->isOperational() ? 'client.dashboard' : 'client.billing', [], "You are now in {$store->name}."));
    }
}
