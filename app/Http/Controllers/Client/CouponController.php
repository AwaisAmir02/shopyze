<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\TenantRule;
use App\Models\Coupon;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    /**
     * Display a listing of coupons.
     */
    public function index()
    {
        $coupons = Coupon::orderBy('created_at', 'desc')->paginate(15);
        return view('client.coupons.index', compact('coupons'));
    }

    /**
     * Show form for creating a new coupon.
     */
    public function create()
    {
        return view('client.coupons.create');
    }

    /**
     * Store coupon.
     */
    public function store(Request $request)
    {
        $request->validate([
            // Unique within this store only (DB index is (tenant_id, code)).
            'code' => ['required', 'string', 'max:50', TenantRule::unique('coupons', 'code')],
            'discount_type' => 'required|in:fixed,percentage',
            'value' => 'required|numeric|min:0',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after_or_equal:starts_at',
        ]);

        $coupon = Coupon::create([
            'code' => strtoupper($request->code),
            'discount_type' => $request->discount_type,
            'value' => $request->value,
            'starts_at' => $request->starts_at,
            'ends_at' => $request->ends_at,
        ]);

        ActivityLog::log('coupon.created', "Created coupon \"{$coupon->code}\"", $coupon);

        return redirect()->route('client.coupons.index')->with('success', 'Promo coupon created successfully.');
    }

    /**
     * Show form for editing coupon.
     */
    public function edit(Coupon $coupon)
    {
        return view('client.coupons.edit', compact('coupon'));
    }

    /**
     * Update coupon.
     */
    public function update(Request $request, Coupon $coupon)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:50', TenantRule::unique('coupons', 'code')->ignore($coupon->id)],
            'discount_type' => 'required|in:fixed,percentage',
            'value' => 'required|numeric|min:0',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after_or_equal:starts_at',
        ]);

        $coupon->update([
            'code' => strtoupper($request->code),
            'discount_type' => $request->discount_type,
            'value' => $request->value,
            'starts_at' => $request->starts_at,
            'ends_at' => $request->ends_at,
        ]);

        return redirect()->route('client.coupons.index')->with('success', 'Coupon details updated.');
    }

    /**
     * Delete coupon.
     */
    public function destroy(Coupon $coupon)
    {
        $code = $coupon->code;
        $coupon->delete();

        ActivityLog::log('coupon.deleted', "Deleted coupon \"{$code}\"");

        return redirect()->route('client.coupons.index')->with('success', 'Coupon deleted.');
    }
}
