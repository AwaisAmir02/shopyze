<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Plan;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    /**
     * Display a listing of plans.
     */
    public function index()
    {
        return view('admin.plans.index', ['plans' => Plan::all(), 'trialDays' => PlatformSetting::trialDays()]);
    }

    /** The free trial for new signups. Trials already running keep their end date. */
    public function updateTrial(Request $request)
    {
        $data = $request->validate(['trial_days' => 'required|integer|min:1|max:365']);

        PlatformSetting::updateOrCreate(['key' => PlatformSetting::TRIAL_DAYS], ['value' => (string) $data['trial_days']]);
        ActivityLog::log('settings.trial_days', "Set the free trial to {$data['trial_days']} day(s)");

        return redirect()->route('admin.plans.index')->with('success', 'New stores now get a free trial of ' . $data['trial_days'] . ' ' . str('day')->plural((int) $data['trial_days']) . '.');
    }

    /**
     * Show the form for creating a new plan.
     */
    public function create()
    {
        return view('admin.plans.create');
    }

    /**
     * Store a newly created plan.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0|max:99999999',
            'price_pkr' => 'nullable|numeric|min:0|max:99999999',
            'billing_cycle' => 'required|in:monthly,yearly',
            'max_products' => 'required|integer|min:1',
            'custom_domain_allowed' => 'required|boolean',
            'features' => 'nullable|array',
            'features.*' => 'nullable|string|max:255',
        ]);

        // Clean up features array (remove empty inputs)
        $features = array_values(array_filter($request->input('features', []), function($val) {
            return !empty(trim($val));
        }));

        Plan::create([
            'name' => $request->name,
            'price' => $request->price,
            'price_pkr' => $request->price_pkr,
            'billing_cycle' => $request->billing_cycle,
            'max_products' => $request->max_products,
            'custom_domain_allowed' => $request->custom_domain_allowed,
            'features' => $features,
        ]);

        return redirect()->route('admin.plans.index')->with('success', 'Plan created successfully.');
    }

    /**
     * Show the form for editing the plan.
     */
    public function edit(Plan $plan)
    {
        return view('admin.plans.edit', compact('plan'));
    }

    /**
     * Update the plan.
     */
    public function update(Request $request, Plan $plan)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0|max:99999999',
            'price_pkr' => 'nullable|numeric|min:0|max:99999999',
            'billing_cycle' => 'required|in:monthly,yearly',
            'max_products' => 'required|integer|min:1',
            'custom_domain_allowed' => 'required|boolean',
            'features' => 'nullable|array',
            'features.*' => 'nullable|string|max:255',
        ]);

        $features = array_values(array_filter($request->input('features', []), function($val) {
            return !empty(trim($val));
        }));

        $plan->update([
            'name' => $request->name,
            'price' => $request->price,
            'price_pkr' => $request->price_pkr,
            'billing_cycle' => $request->billing_cycle,
            'max_products' => $request->max_products,
            'custom_domain_allowed' => $request->custom_domain_allowed,
            'features' => $features,
        ]);

        return redirect()->route('admin.plans.index')->with('success', 'Plan updated successfully.');
    }

    /**
     * Remove the plan.
     */
    public function destroy(Plan $plan)
    {
        // Check if plan has active tenants
        if ($plan->tenants()->count() > 0) {
            return redirect()->route('admin.plans.index')->with('error', 'Cannot delete plan because it is currently assigned to one or more tenant stores.');
        }

        $plan->delete();
        return redirect()->route('admin.plans.index')->with('success', 'Plan deleted successfully.');
    }
}
