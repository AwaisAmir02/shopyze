<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\Tenant;
use App\Services\Domains\CustomDomains;
use Illuminate\Http\Request;

/**
 * Super-admin management of a store's custom domains: add (pending), verify /
 * re-check the DNS TXT record, and remove. To replace a domain, add the new
 * one and remove the old one once the new one is verified, so the store is
 * never without a working address.
 */
class TenantDomainController extends Controller
{
    public function __construct(private CustomDomains $domains)
    {
    }

    public function store(Request $request, Tenant $tenant)
    {
        $request->merge(['custom_domain' => Domain::normalize($request->input('custom_domain'))]);

        $request->validateWithBag('domain', [
            'custom_domain' => CustomDomains::rules(),
        ], [
            'custom_domain.unique' => 'That domain is already attached to a store.',
        ]);

        CustomDomains::assertPlanAllows($tenant->plan, 'custom_domain', 'domain');

        $domain = $this->domains->add($tenant, $request->input('custom_domain'));

        return redirect()->route('admin.tenants.edit', $tenant)
            ->with('success', "Added {$domain->domain}. It stays inactive until its DNS TXT record is verified.");
    }

    public function verify(Tenant $tenant, Domain $domain)
    {
        if ($domain->isVerified()) {
            return back()->with('success', "{$domain->domain} is already verified.");
        }

        $result = $this->domains->check($domain);

        if ($result['verified']) {
            return back()->with('success', "{$domain->domain} is verified and now routes to {$tenant->name}.");
        }

        return back()->with('error', CustomDomains::failureMessage($domain, $result['found']));
    }

    public function destroy(Tenant $tenant, Domain $domain)
    {
        if (! $domain->isCustom()) {
            return back()->with('error', "The platform subdomain {$domain->domain} can't be removed.");
        }

        $host = $domain->domain;
        $this->domains->remove($domain);

        return back()->with('success', "Removed {$host}. It no longer routes to {$tenant->name}.");
    }
}
