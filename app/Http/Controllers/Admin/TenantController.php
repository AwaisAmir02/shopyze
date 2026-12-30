<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use App\Models\Domain;
use App\Models\Subscription;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Exceptions\CentralDomainNotConfigured;
use App\Services\TenantProvisioner;
use App\Services\Domains\CustomDomains;
use App\Services\Domains\StoreAddress;
use Illuminate\Database\UniqueConstraintViolationException;

class TenantController extends Controller
{
    /**
     * Display a listing of the tenants.
     */
    public function index(Request $request)
    {
        $query = Tenant::with(['plan', 'domains', 'organization']);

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
        $request->merge(['custom_domain' => Domain::normalize($request->input('custom_domain')) ?: null]);

        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['required', 'alpha_dash', 'max:63', fn ($attribute, $value, $fail) => StoreAddress::isTaken(strtolower((string) $value)) ? $fail('That address is taken or reserved.') : null],
            'plan_id' => 'required|exists:plans,id',
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|unique:client_users,email|max:255',
            'owner_password' => 'required|string|min:8|max:255',
            'custom_domain' => CustomDomains::rules(required: false),
        ], [
            'custom_domain.unique' => 'That domain is already attached to a store.',
        ]);

        $plan = Plan::findOrFail($request->plan_id);
        if ($request->filled('custom_domain')) {
            CustomDomains::assertPlanAllows($plan);
        }

        try {
            [$tenant] = app(TenantProvisioner::class)->provision(
                storeName: $request->name,
                slug: $request->slug,
                plan: $plan,
                ownerName: $request->owner_name,
                ownerEmail: $request->owner_email,
                ownerPassword: $request->owner_password,
            );
        } catch (CentralDomainNotConfigured $e) {
            // Nothing was created.
            report($e);
            return back()->withInput($request->except('owner_password'))
                ->withErrors(['slug' => $e->getMessage()]);
        }

        if (! $request->filled('custom_domain')) {
            return redirect()->route('admin.tenants.index')->with('success', 'Tenant store provisioned successfully.');
        }

        // The store exists either way; the domain is an optional extra.
        try {
            $domain = app(CustomDomains::class)->add($tenant, $request->custom_domain);
        } catch (UniqueConstraintViolationException) {
            // Claimed by another store between validation and insert.
            return redirect()->to(route('admin.tenants.edit', $tenant) . '#domains')
                ->with('error', "Store provisioned, but {$request->custom_domain} was just attached to another store and was not added.");
        }

        return redirect()->to(route('admin.tenants.edit', $tenant) . '#domains')
            ->with('success', "Tenant store provisioned. {$domain->domain} is pending: give the owner the TXT record below, then verify it.");
    }

    /**
     * Show the form for editing the tenant.
     */
    public function edit(Tenant $tenant)
    {
        $plans = Plan::all();
        $tenant->load('domains', 'plan');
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
        ]);

        $previousStatus = $tenant->status;

        DB::transaction(function() use ($request, $tenant) {
            $tenant->update([
                'name' => $request->name,
                'plan_id' => $request->plan_id,
                'status' => $request->status,
            ]);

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
