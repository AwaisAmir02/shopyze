<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Services\Domains\CustomDomains;
use App\Services\Domains\StoreAddress;
use App\Support\OneTimeSignIn;
use App\Support\TenantUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Settings → Store address: the store's own part of our address, and domains of the owner's own. Owner only. */
class StoreAddressController extends Controller
{
    /** That a store can have waiting or in use. */
    private const MAX_DOMAINS = 3;

    public function update(Request $request)
    {
        $tenant = app('tenant');
        $request->merge(['slug' => strtolower(trim((string) $request->string('slug')))]);
        $slug = $request->validate([
            'slug' => ['required', 'string', 'regex:' . StoreAddress::PATTERN, fn ($attribute, $value, $fail) => StoreAddress::isTaken($value, $tenant) ? $fail('That address is taken. Try another one.') : null],
        ], ['slug.regex' => 'Use 3 to 50 letters, numbers and hyphens, with a letter or number at both ends.', 'slug.required' => 'Enter an address.'])['slug'];
        if ($slug === $tenant->slug) {
            return $this->back()->with('success', 'That is your address already.');
        }

        try {
            $isChanged = StoreAddress::change($tenant, $slug);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'That address was just taken. Try another one.']);
        }
        if (! $isChanged) {
            throw ValidationException::withMessages(['slug' => 'You have changed your address ' . StoreAddress::MAX_FORMER . ' times, and we keep the old ones for you. You can go back to one of those, or write to support.']);
        }

        // On their own domain they stay where they are.
        $message = 'Your store address is now ' . TenantUrl::subdomainFor($slug) . '.';
        if (app()->bound(Domain::class) && app(Domain::class)->isCustom()) {
            return $this->back()->with('success', $message);
        }

        return redirect()->away(OneTimeSignIn::url($tenant, $request->user('client'), 'client.settings.index', ['domains'], $message));
    }

    /** Connect a domain of their own. It does nothing until its DNS shows that it is theirs. */
    public function connect(Request $request, CustomDomains $domains)
    {
        $tenant = app('tenant');
        $host = Domain::normalize($request->input('custom_domain'));
        $request->merge(['custom_domain' => $host]);
        CustomDomains::assertPlanAllows($tenant->plan);
        CustomDomains::releaseStale($host);
        $request->validate(['custom_domain' => CustomDomains::rules()], ['custom_domain.unique' => 'That domain is already attached to a store.', 'custom_domain.required' => 'Enter your domain.']);
        if ($tenant->domains()->where('type', Domain::TYPE_CUSTOM)->count() >= self::MAX_DOMAINS) {
            throw ValidationException::withMessages(['custom_domain' => 'You have ' . self::MAX_DOMAINS . ' domains. Remove one first.']);
        }

        try {
            $domains->add($tenant, $host);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['custom_domain' => 'That domain is already attached to a store.']);
        }

        return $this->back()->with('success', "Added {$host}. Now add the TXT record shown below at your domain's provider, then click Verify.");
    }

    public function disconnect(Domain $domain, CustomDomains $domains)
    {
        abort_unless($domain->tenant_id === app('tenant')->id && $domain->isCustom(), 404);
        // The page they are on goes with it.
        if (app()->bound(Domain::class) && app(Domain::class)->is($domain)) {
            return $this->back()->with('error', "You are using {$domain->domain} now. Sign in on " . TenantUrl::primaryHost(app('tenant')) . ' to remove it.');
        }
        $domains->remove($domain);

        return $this->back()->with('success', "Removed {$domain->domain}.");
    }

    private function back()
    {
        return redirect()->route('client.settings.index', 'domains');
    }
}
