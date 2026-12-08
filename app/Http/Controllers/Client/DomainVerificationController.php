<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Services\Domains\CustomDomains;

/**
 * Lets a store owner re-run the DNS TXT check on their own pending custom
 * domain once they've created the record. Adding and removing custom domains
 * stays with the platform super-admin (it also needs a hosting-panel step).
 */
class DomainVerificationController extends Controller
{
    public function __invoke(Domain $domain, CustomDomains $domains)
    {
        // Domain isn't tenant-scoped (it's what resolves the tenant), so
        // check ownership explicitly.
        abort_unless($domain->tenant_id === app('tenant')->id && $domain->isCustom(), 404);

        if ($domain->isVerified()) {
            return back()->with('success', "{$domain->domain} is already verified.");
        }

        $result = $domains->check($domain);

        if ($result['verified']) {
            return back()->with('success', "{$domain->domain} is verified. It will serve your store once the platform has finished setting it up on the server.");
        }

        return back()->with('error', CustomDomains::failureMessage($domain, $result['found']));
    }
}
