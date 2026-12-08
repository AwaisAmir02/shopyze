<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use App\Models\Domain;
use App\Models\Subscription;
use App\Models\ClientUser;
use App\Models\ActivityLog;
use App\Mail\Tenants\StoreProvisioned;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Support\TenantUrl;
use Spatie\Permission\Models\Role;

class TenantController extends Controller
{
    /**
     * Display a listing of the tenants.
     */
    public function index(Request $request)
    {
        $query = Tenant::with(['plan', 'domains']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('owner_email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $tenants = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('admin.tenants.index', compact('tenants'));
    }

    /**
     * Show the form for creating a new tenant.
     */
    public function create()
    {
        $plans = Plan::all();
        return view('admin.tenants.create', compact('plans'));
    }

    /**
     * Store a newly created tenant.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|alpha_dash|unique:tenants,slug|max:255',
            'plan_id' => 'required|exists:plans,id',
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|unique:client_users,email|max:255',
            'owner_password' => 'required|string|min:8|max:255',
        ]);

        try {
            $centralDomain = TenantUrl::requireCentralDomain();
        } catch (\RuntimeException $e) {
            report($e);
            return back()->withInput($request->except('owner_password'))
                ->withErrors(['slug' => $e->getMessage()]);
        }

        $tenant = null;
        $owner = null;

        DB::transaction(function() use ($request, $centralDomain, &$tenant, &$owner) {
            $plan = Plan::findOrFail($request->plan_id);

            // 1. Create Tenant
            $tenant = Tenant::create([
                'name' => $request->name,
                'slug' => $request->slug,
                'status' => 'active',
                'plan_id' => $plan->id,
                'owner_name' => $request->owner_name,
                'owner_email' => $request->owner_email,
            ]);

            // 2. Create default Subdomain: <slug>.<CENTRAL_DOMAIN>
            $subdomainName = strtolower($request->slug) . '.' . $centralDomain;

            Domain::create([
                'tenant_id' => $tenant->id,
                'domain' => $subdomainName,
                'type' => 'subdomain',
                'is_primary' => true,
                'verified_at' => now(),
            ]);

            // 3. Create Subscription
            Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addMonth(),
            ]);

            // 4. Create Client User (Store Owner)
            // Temporarily bind tenant to container so model booting applies scope/listeners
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

            \App\Models\StorefrontSection::seedDefaultsForCurrentTenant();
        });

        // Scheme/port follow the live request (https in production), never a literal http://
        $dashboardUrl = TenantUrl::adminLogin($tenant);

        Mail::to($owner->email)->send(new StoreProvisioned($tenant, $owner, $dashboardUrl));

        return redirect()->route('admin.tenants.index')->with('success', 'Tenant store provisioned successfully.');
    }

    /**
     * Show the form for editing the tenant.
     */
    public function edit(Tenant $tenant)
    {
        $plans = Plan::all();
        $tenant->load('domains');
        return view('admin.tenants.edit', compact('tenant', 'plans'));
    }

    /**
     * Update the tenant.
     */
    public function update(Request $request, Tenant $tenant)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'plan_id' => 'required|exists:plans,id',
            'status' => 'required|in:active,suspended,expired',
            'custom_domain' => 'nullable|string|max:255',
        ]);

        $previousStatus = $tenant->status;

        DB::transaction(function() use ($request, $tenant) {
            $tenant->update([
                'name' => $request->name,
                'plan_id' => $request->plan_id,
                'status' => $request->status,
            ]);

            // Manage Custom Domain if provided
            if ($request->filled('custom_domain')) {
                // Check if plan allows custom domain
                $plan = Plan::findOrFail($request->plan_id);
                if (!$plan->custom_domain_allowed) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'custom_domain' => 'The selected plan does not allow custom domains.',
                    ]);
                }

                // Look up or create custom domain record
                $domain = Domain::where('tenant_id', $tenant->id)
                    ->where('type', 'custom')
                    ->first();

                if ($domain) {
                    $domain->update([
                        'domain' => $request->custom_domain,
                    ]);
                } else {
                    Domain::create([
                        'tenant_id' => $tenant->id,
                        'domain' => $request->custom_domain,
                        'type' => 'custom',
                        'is_primary' => false,
                        'verified_at' => now(), // Auto verify for MVP
                    ]);
                }
            } else {
                // Delete custom domain if cleared
                Domain::where('tenant_id', $tenant->id)
                    ->where('type', 'custom')
                    ->delete();
            }

            // Sync subscription plan if it changed
            $subscription = Subscription::where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->first();

            if ($subscription && $subscription->plan_id != $request->plan_id) {
                $subscription->update([
                    'plan_id' => $request->plan_id,
                ]);
            }
        });

        if ($previousStatus !== $tenant->status) {
            app()->instance('tenant', $tenant);
            ActivityLog::log('tenant.status_changed', "Tenant \"{$tenant->name}\" status: {$previousStatus} → {$tenant->status}", $tenant);
            app()->forgetInstance('tenant');
        }

        return redirect()->route('admin.tenants.index')->with('success', 'Tenant store details updated.');
    }

    /**
     * Remove the tenant.
     */
    public function destroy(Tenant $tenant)
    {
        // Deleting tenant cascades to domains, subscriptions, client users, etc.
        $tenant->delete();
        return redirect()->route('admin.tenants.index')->with('success', 'Tenant store deleted.');
    }
}
