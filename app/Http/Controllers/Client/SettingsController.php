<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Models\ActivityLog;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    /** The screens of the settings: address => name. */
    public const SECTIONS = ['general' => 'General', 'shipping' => 'Shipping', 'tax' => 'Tax', 'domains' => 'Domains'];

    public function index(string $section = 'general')
    {
        return view('client.settings.index', [
            'section' => $section,
            'shippingMethods' => ShippingMethod::orderBy('id')->get(),
            'taxSettings' => TaxSetting::orderBy('id')->get(),
            'domains' => app('tenant')->domains()->orderByRaw("type = 'custom'")->orderBy('id')->get(),
            'isOwner' => (bool) auth('client')->user()?->hasRole('Owner'),
        ]);
    }

    /** The store's display currency (owner only). Prices are not converted. */
    public function currency(Request $request)
    {
        abort_unless(auth('client')->user()?->hasRole('Owner'), 403, 'Only the store owner can change the currency.');

        $data = $request->validate([
            'currency_code' => ['required', 'string', Rule::in(Currency::codes())],
        ], ['currency_code.in' => 'Choose one of the listed currencies.']);

        $tenant = app('tenant');
        $old = Currency::current($tenant);
        $tenant->update(['currency_code' => $data['currency_code']]);

        if ($old !== $data['currency_code']) {
            ActivityLog::log('settings.currency', "Changed store currency from {$old} to {$data['currency_code']}", $tenant);
        }

        return redirect()->route('client.settings.index')->with('success', 'Currency set to ' . $data['currency_code'] . '. Prices now show as ' . Currency::format(1500, $data['currency_code']) . '.');
    }

    /** The delivery options shoppers choose from: the submitted rows replace the saved ones. */
    public function shipping(Request $request)
    {
        $rows = $request->validate([
            'rows' => 'required|array|max:50',
            'rows.*.name' => 'required|string|max:255',
            'rows.*.cost' => 'required|numeric|min:0|max:99999999.99',
            'rows.*.estimated_days' => 'required|string|max:100',
        ], ['rows.required' => 'Add at least one delivery option: without one nobody can order.'], $this->names([
            'name' => 'method name', 'cost' => 'cost', 'estimated_days' => 'estimate',
        ]))['rows'];

        $this->replace(ShippingMethod::class, $rows);

        return redirect()->route('client.settings.index', 'shipping')->with('success', 'Shipping options saved.');
    }

    /** The tax added per country. No rows: no tax. */
    public function tax(Request $request)
    {
        $rows = $request->validate([
            'rows' => 'nullable|array|max:250',
            'rows.*.country_code' => 'required|string|alpha:ascii|size:2|distinct:ignore_case',
            'rows.*.rate_percentage' => 'required|numeric|min:0|max:100',
        ], [], $this->names(['country_code' => 'country code', 'rate_percentage' => 'rate']))['rows'] ?? [];

        $this->replace(TaxSetting::class, array_map(fn ($row) => ['country_code' => strtoupper($row['country_code']), 'is_active' => true] + $row, $rows));

        return redirect()->route('client.settings.index', 'tax')->with('success', 'Tax rates saved.');
    }

    /** @param class-string<ShippingMethod|TaxSetting> $model */
    private function replace(string $model, array $rows): void
    {
        DB::transaction(function () use ($model, $rows) {
            $model::query()->delete();
            foreach ($rows as $row) {
                $model::create($row);
            }
        });
    }

    /** What messages call the fields of a row. */
    private function names(array $fields): array
    {
        return collect($fields)->mapWithKeys(fn ($name, $field) => ["rows.*.{$field}" => $name])->all();
    }
}
