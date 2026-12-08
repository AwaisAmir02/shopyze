<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Exceptions\CentralDomainNotConfigured;
use App\Services\TenantProvisioner;
use App\Support\TenantUrl;
use Illuminate\Http\Request;

class MarketingController extends Controller
{
    /**
     * Display the marketing homepage.
     */
    public function home()
    {
        $plans = Plan::all();
        return view('marketing.home', compact('plans'));
    }

    /**
     * Display the plans and pricing page.
     */
    public function pricing()
    {
        $plans = Plan::all();
        return view('marketing.pricing', compact('plans'));
    }

    /**
     * Display the about and contact page.
     */
    public function about()
    {
        return view('marketing.about');
    }

    /**
     * Show the signup form for a specific plan.
     */
    public function signup(Plan $plan)
    {
        return view('marketing.signup', compact('plan'));
    }

    /**
     * Handle the store registration and simulated payment.
     */
    public function register(Request $request, Plan $plan)
    {
        $request->validate([
            'store_name' => 'required|string|max:255',
            'slug' => 'required|alpha_dash|unique:tenants,slug|max:255',
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|unique:client_users,email|max:255',
            'owner_password' => 'required|string|min:8|max:255',
            'card_name' => 'required|string|max:255',
            'card_number' => 'required|string|min:16|max:19',
        ]);

        try {
            [$tenant] = app(TenantProvisioner::class)->provision(
                storeName: $request->store_name,
                slug: $request->slug,
                plan: $plan,
                ownerName: $request->owner_name,
                ownerEmail: $request->owner_email,
                ownerPassword: $request->owner_password,
                recordPayment: true,
            );
        } catch (CentralDomainNotConfigured $e) {
            // Nothing was created.
            report($e);
            return back()->withInput($request->except(['owner_password', 'card_number']))
                ->withErrors(['slug' => 'Store signup is temporarily unavailable. Please contact support.']);
        }

        // Scheme/port follow the live request (https in production), never a literal http://
        $dashboardUrl = TenantUrl::adminLogin($tenant);

        return redirect()->away($dashboardUrl)->with('success', 'Store successfully created! Please log in with your credentials.');
    }
}
