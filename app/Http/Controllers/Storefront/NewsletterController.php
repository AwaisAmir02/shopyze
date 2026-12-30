<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /**
     * Store a newsletter signup email for the current tenant.
     */
    public function subscribe(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ]);

        NewsletterSubscriber::firstOrCreate([
            'tenant_id' => app('tenant')->id,
            'email' => $request->input('email'),
        ]);

        return redirect()->back()->with('success', __('Thanks for subscribing! Watch your inbox for a 10% off code.'));
    }
}
