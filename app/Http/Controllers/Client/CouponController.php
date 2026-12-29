<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\TenantRule;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
        return $this->form(new Coupon(['discount_type' => 'percentage', 'starts_at' => today(), 'ends_at' => today()->addDays(30)]));
    }

    /**
     * Store coupon.
     */
    public function store(Request $request)
    {
        $coupon = Coupon::create($this->validated($request));

        ActivityLog::log('coupon.created', "Created coupon \"{$coupon->code}\"", $coupon);

        return redirect()->route('client.coupons.index')->with('success', 'Promo coupon created successfully.');
    }

    /**
     * Show form for editing coupon.
     */
    public function edit(Coupon $coupon)
    {
        return $this->form($coupon);
    }

    /**
     * Update coupon.
     */
    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validated($request, $coupon));

        return redirect()->route('client.coupons.index')->with('success', 'Coupon details updated.');
    }

    private function form(Coupon $coupon)
    {
        return view('client.coupons.form', [
            'coupon' => $coupon,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'parent_id']),
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku']),
        ]);
    }

    /** The coupon's columns: what doesn't belong to the chosen type or scope is emptied. */
    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $type = $request->input('discount_type');
        $data = $request->validate([
            // Unique within this store only (DB index is (tenant_id, code)).
            'code' => ['required', 'string', 'max:50', TenantRule::unique('coupons', 'code')->ignore($coupon?->id)],
            'discount_type' => ['required', Rule::in(array_keys(Coupon::TYPES))],
            'value' => match ($type) {
                'free_shipping' => 'nullable',
                'fixed' => 'required|numeric|min:0|max:99999999',
                default => 'required|numeric|min:0|max:100',
            },
            'buy_qty' => 'exclude_unless:discount_type,buy_x_get_y|required|integer|min:1|max:1000',
            'get_qty' => 'exclude_unless:discount_type,buy_x_get_y|required|integer|min:1|max:1000',
            'min_purchase_amount' => 'nullable|numeric|min:0|max:99999999',
            'usage_limit' => 'nullable|integer|min:1|max:1000000000',
            'applies_to' => 'nullable|in:all,categories,products',
            'category_ids' => 'exclude_unless:applies_to,categories|required|array|max:1000',
            'category_ids.*' => ['integer', TenantRule::exists('categories')],
            'product_ids' => 'exclude_unless:applies_to,products|required|array|max:1000',
            'product_ids.*' => ['integer', TenantRule::exists('products')],
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after_or_equal:starts_at',
        ], [
            'category_ids.required' => 'Tick at least one category, or let the coupon apply to the whole store.',
            'product_ids.required' => 'Tick at least one product, or let the coupon apply to the whole store.',
        ], ['value' => $type === 'fixed' ? 'amount' : 'percentage', 'buy_qty' => 'number to buy', 'get_qty' => 'number they get']);

        $ids = fn (string $key) => isset($data[$key]) ? array_values(array_unique(array_map('intval', $data[$key]))) : null;

        return [
            'code' => strtoupper(trim($data['code'])),
            'discount_type' => $data['discount_type'],
            'value' => $type === 'free_shipping' ? 0 : $data['value'],
            'buy_qty' => $data['buy_qty'] ?? null,
            'get_qty' => $data['get_qty'] ?? null,
            'min_purchase_amount' => ((float) ($data['min_purchase_amount'] ?? 0)) ?: null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'category_ids' => $ids('category_ids'),
            'product_ids' => $ids('product_ids'),
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
        ];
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
