<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\SupportTicket;
use App\Services\Domains\CustomDomains;

/**
 * Lets a store owner re-run the DNS TXT check on their own pending custom
 * domain once they've created the record. The hosting-panel step that is left
 * then reaches the platform's super-admin as a support ticket.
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
            SupportTicket::create([
                'subject' => "Set up {$domain->domain}",
                'message' => "The domain {$domain->domain} is verified. Please add it to the server, with a certificate, and answer here when it works.",
                'status' => 'open',
            ]);

            return back()->with('success', "{$domain->domain} is verified. We have been told to set it up on the server, and answer you under Support when it works.");
        }

        return back()->with('error', CustomDomains::failureMessage($domain, $result['found']));
    }
}
