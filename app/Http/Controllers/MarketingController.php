<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\Domain;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\ClientUser;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Mail\Tenants\StoreProvisioned;
use App\Support\TenantUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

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
            $centralDomain = TenantUrl::requireCentralDomain();
        } catch (\RuntimeException $e) {
            report($e);
            return back()->withInput($request->except(['owner_password', 'card_number']))
                ->withErrors(['slug' => 'Store signup is temporarily unavailable. Please contact support.']);
        }

        $owner = null;

        $tenant = DB::transaction(function() use ($request, $plan, $centralDomain, &$owner) {
            // 1. Create Tenant Store
            $tenant = Tenant::create([
                'name' => $request->store_name,
                'slug' => $request->slug,
                'status' => 'active',
                'plan_id' => $plan->id,
                'owner_name' => $request->owner_name,
                'owner_email' => $request->owner_email,
                'logo_path' => 'https://images.unsplash.com/photo-1472851294608-062f824d29cc?w=300&auto=format&fit=crop&q=60', // Default store logo
                'banner_path' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1600&auto=format&fit=crop&q=80', // Default store banner
                'accent_color' => '#4f46e5', // Default Indigo
                'tagline' => 'Premium E-Commerce Store',
                'subheadline' => 'Welcome to our online store. Browse our curated products.',
            ]);

            // 2. Setup Subdomain mapping: <slug>.<CENTRAL_DOMAIN>
            $subdomainName = strtolower($request->slug) . '.' . $centralDomain;

            Domain::create([
                'tenant_id' => $tenant->id,
                'domain' => $subdomainName,
                'type' => 'subdomain',
                'is_primary' => true,
                'verified_at' => now(),
            ]);

            // 3. Create Subscription
            $subscription = Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addMonth(),
            ]);

            // Create Invoice
            SubscriptionInvoice::create([
                'subscription_id' => $subscription->id,
                'amount' => $plan->price,
                'gateway' => 'stripe',
                'transaction_id' => 'ch_self_' . uniqid(),
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            // 4. Create Owner User
            // Bind tenant to container temporarily for seeder/listeners context
            app()->instance('tenant', $tenant);

            $ownerRole = Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'client']);

            $user = ClientUser::create([
                'tenant_id' => $tenant->id,
                'name' => $request->owner_name,
                'email' => $request->owner_email,
                'password' => Hash::make($request->owner_password),
            ]);
            $user->assignRole($ownerRole);
            $owner = $user;

            // 5. Seed some basic initial settings/data for a working storefront out-of-the-box
            $apparel = Category::create([
                'tenant_id' => $tenant->id,
                'name' => 'Fashion & Apparel',
            ]);

            $shoes = Category::create([
                'tenant_id' => $tenant->id,
                'name' => 'Shoes & Sneakers',
                'parent_id' => $apparel->id,
            ]);

            $product = Product::create([
                'tenant_id' => $tenant->id,
                'category_id' => $shoes->id,
                'name' => 'Classic Sport Sneaker',
                'slug' => 'classic-sport-sneaker',
                'description' => 'A comfortable everyday sneaker featuring breathable fabric and soft sole, suitable for sport or casual outfits.',
                'price' => 59.99,
                'sku' => 'SNEAKER-001',
                'stock_qty' => 30,
                'status' => 'active',
            ]);

            ProductImage::create([
                'product_id' => $product->id,
                'path' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&auto=format&fit=crop&q=60',
                'sort_order' => 1,
            ]);

            ShippingMethod::create([
                'tenant_id' => $tenant->id,
                'name' => 'Standard Shipping',
                'cost' => 4.99,
                'estimated_days' => '3-5 days',
            ]);

            TaxSetting::create([
                'tenant_id' => $tenant->id,
                'name' => 'Sales Tax',
                'country_code' => 'US',
                'rate_percentage' => 8.25, // default 8.25%
                'is_active' => true,
            ]);

            \App\Models\StorefrontSection::seedDefaultsForCurrentTenant();

            return $tenant;
        });

        // Scheme/port follow the live request (https in production), never a literal http://
        $dashboardUrl = TenantUrl::adminLogin($tenant);

        Mail::to($owner->email)->send(new StoreProvisioned($tenant, $owner, $dashboardUrl));

        return redirect()->away($dashboardUrl)->with('success', 'Store successfully created! Please log in with your credentials.');
    }
}
