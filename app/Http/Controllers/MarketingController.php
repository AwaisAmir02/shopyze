<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Exceptions\CentralDomainNotConfigured;
use App\Services\TenantProvisioner;
use App\Support\TenantUrl;
use App\Mail\Marketing\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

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
     * Platform privacy policy.
     */
    public function privacy()
    {
        return view('marketing.privacy');
    }

    /**
     * Platform terms of service.
     */
    public function terms()
    {
        return view('marketing.terms');
    }

    /**
     * Deliver the About page contact form to the support inbox.
     */
    public function contact(Request $request)
    {
        // Honeypot: real visitors never see or fill the "website" field.
        if ($request->filled('website')) {
            return back()->with('success', 'Thanks! Your message has been sent. We will get back to you shortly.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'message' => 'required|string|min:10|max:5000',
        ]);

        $to = config('mail.contact_address') ?: config('mail.from.address');

        try {
            Mail::to($to)->send(new ContactMessage($data['name'], $data['email'], $data['message']));
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors([
                'message' => 'Sorry, your message could not be sent right now. Please try again later.',
            ]);
        }

        return redirect()->to(route('marketing.about') . '#contact')
            ->with('success', 'Thanks! Your message has been sent. We will get back to you shortly.');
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
