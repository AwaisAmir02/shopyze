<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Exceptions\CentralDomainNotConfigured;
use App\Services\TenantProvisioner;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use App\Support\TenantUrl;
use App\Mail\Marketing\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class MarketingController extends Controller
{
    /** The pages listed in sitemap.xml. Add new public pages here. */
    private const SITEMAP = ['marketing.home', 'marketing.features', 'marketing.themes', 'marketing.pricing', 'marketing.about', 'marketing.developers', 'marketing.privacy', 'marketing.terms'];

    /**
     * Display the marketing homepage.
     */
    public function home(ThemeRegistry $themes)
    {
        return view('marketing.home', [
            'plans' => Plan::orderBy('price')->get(),
            'themes' => $themes->all(),
            'trialDays' => PlatformSetting::trialDays(),
        ]);
    }

    /** What a store can do. Every claim on it must be something the app really does. */
    public function features()
    {
        return view('marketing.features', ['trialDays' => PlatformSetting::trialDays()]);
    }

    /** The storefront themes, with their price when one is for sale. */
    public function themes(ThemeRegistry $themes, ThemeSales $sales)
    {
        return view('marketing.themes', [
            'themes' => $themes->all(),
            'listings' => $sales->listings(),
            'trialDays' => PlatformSetting::trialDays(),
        ]);
    }

    /**
     * Display the plans and pricing page.
     */
    public function pricing(ThemeSales $sales)
    {
        return view('marketing.pricing', [
            'plans' => Plan::orderBy('price')->get(),
            'freeThemes' => collect($sales->listings())->where('is_for_sale', false)->count(),
            'trialDays' => PlatformSetting::trialDays(),
        ]);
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
     * Webhooks, and how plugins are built.
     */
    public function developers()
    {
        return view('marketing.developers');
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

        $form = route('marketing.about') . '#contact'; // the form is far down the page, and so are its errors
        try {
            $data = $request->validate([
                'name' => 'required|string|max:100',
                'email' => 'required|email|max:255',
                'message' => 'required|string|min:10|max:5000',
            ]);
        } catch (ValidationException $e) {
            throw $e->redirectTo($form);
        }

        $to = config('mail.contact_address');

        try {
            Mail::to($to)->send(new ContactMessage($data['name'], $data['email'], $data['message']));
        } catch (\Throwable $e) {
            report($e);
            return redirect()->to($form)->withInput()->withErrors([
                'message' => 'Sorry, your message could not be sent right now. Please try again later.',
            ]);
        }

        // The thank-you shows at the top of the page.
        return redirect()->route('marketing.about')
            ->with('success', 'Thanks! Your message has been sent. We will get back to you shortly.');
    }

    /**
     * Show the signup form for a specific plan.
     */
    public function signup(Plan $plan)
    {
        return view('marketing.signup', ['plan' => $plan, 'trialDays' => PlatformSetting::trialDays()]);
    }

    /**
     * Create the store and start its free trial. Nothing is paid here.
     */
    public function register(Request $request, Plan $plan)
    {
        $request->validate([
            'store_name' => 'required|string|max:255',
            'slug' => 'required|alpha_dash|unique:tenants,slug|max:255',
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|unique:client_users,email|max:255',
            'owner_password' => 'required|string|min:8|max:255',
        ]);

        try {
            [$tenant] = app(TenantProvisioner::class)->provision(
                storeName: $request->store_name,
                slug: $request->slug,
                plan: $plan,
                ownerName: $request->owner_name,
                ownerEmail: $request->owner_email,
                ownerPassword: $request->owner_password,
                trialDays: PlatformSetting::trialDays(),
            );
        } catch (CentralDomainNotConfigured $e) {
            // Nothing was created.
            report($e);
            return back()->withInput($request->except('owner_password'))
                ->withErrors(['slug' => 'Store signup is temporarily unavailable. Please contact support.']);
        }

        // Scheme/port follow the live request (https in production), never a literal http://
        $dashboardUrl = TenantUrl::adminLogin($tenant);

        return redirect()->away($dashboardUrl)->with('success', 'Store successfully created! Please log in with your credentials.');
    }

    /** Where store owners start: each store has its own login page, on its own address. */
    public function login()
    {
        return view('marketing.login');
    }

    /** Send an owner to their store's login page. Only ever to a domain we know. */
    public function findStore(Request $request)
    {
        $request->validate(['store' => 'required|string|max:255']);

        $host = Domain::normalize($request->store);
        $host = str_contains($host, '.') ? $host : TenantUrl::subdomainFor($host);
        $tenant = Domain::verified()->where('domain', $host)->first()?->tenant;

        if (! $tenant) {
            return back()->withInput()->withErrors(['store' => "We couldn't find a store at that address. Please check the spelling."]);
        }

        return redirect()->away(TenantUrl::adminLogin($tenant));
    }

    /** The central site's robots.txt; each store has its own (Storefront\SeoController). */
    public function robots()
    {
        $sitemap = TenantUrl::toHost(TenantUrl::centralDomain(), '/sitemap.xml');

        return response("User-agent: *\nDisallow:\n\nSitemap: {$sitemap}\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** The central site's sitemap.xml. */
    public function sitemap()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (self::SITEMAP as $name) {
            $xml .= '  <url><loc>' . e(TenantUrl::toHost(TenantUrl::centralDomain(), route($name, absolute: false))) . "</loc></url>\n";
        }

        return response($xml . "</urlset>\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
