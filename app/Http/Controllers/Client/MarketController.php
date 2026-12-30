<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Market;
use App\Support\Countries;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Settings → Markets (owner only: they decide in which currency is paid). */
class MarketController extends Controller
{
    public function create()
    {
        return $this->form(new Market(['countries' => [], 'delivery' => [], 'currency_code' => Currency::current()]));
    }

    public function store(Request $request)
    {
        $market = Market::create($this->fields($request));
        ActivityLog::log('market.created', "Added the market {$market->name}", $market);

        return $this->done("{$market->name} added.");
    }

    public function edit(Market $market)
    {
        return $this->form($market);
    }

    public function update(Request $request, Market $market)
    {
        $market->update($this->fields($request, $market));
        ActivityLog::log('market.updated', "Changed the market {$market->name}", $market);

        return $this->done("{$market->name} saved.");
    }

    public function destroy(Market $market)
    {
        $market->delete();
        ActivityLog::log('market.deleted', "Removed the market {$market->name}");

        return $this->done("{$market->name} removed. Its countries now get your store's own currency and delivery options.");
    }

    private function done(string $message)
    {
        return redirect()->route('client.settings.index', 'markets')->with('success', $message);
    }

    private function form(Market $market)
    {
        // The countries of the other markets can't be ticked.
        return view('client.settings.market', [
            'market' => $market,
            'countries' => array_diff_key(Countries::NAMES, $this->taken($market)),
            'taken' => $this->taken($market),
        ]);
    }

    /** @return array<string, string> country => the other market it is in */
    private function taken(?Market $market): array
    {
        $taken = [];
        foreach (Market::whereKeyNot($market?->id)->get() as $other) {
            $taken += array_fill_keys($other->countries, $other->name);
        }

        return $taken;
    }

    private function fields(Request $request, ?Market $market = null): array
    {
        $taken = $this->taken($market);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'currency_code' => ['required', Rule::in([Currency::current(), ...array_keys(Currency::extras())])],
            'countries' => 'required|array|max:250',
            'countries.*' => ['string', 'distinct', Rule::in(array_keys(Countries::NAMES)), function ($attribute, $code, $fail) use ($taken) {
                if (isset($taken[$code])) {
                    $fail(Countries::name($code) . " is in the market {$taken[$code]} already.");
                }
            }],
            'rows' => 'required|array|max:20',
            'rows.*.name' => 'required|string|max:255',
            'rows.*.cost' => 'required|numeric|min:0|max:99999999.99',
            'rows.*.estimated_days' => 'required|string|max:100',
        ], [
            'countries.required' => 'Tick at least one country.',
            'rows.required' => 'Add at least one delivery option: without one nobody there can order.',
            'currency_code.in' => 'Choose your own currency, or one that has a rate in Settings → General.',
        ], ['rows.*.name' => 'method name', 'rows.*.cost' => 'cost', 'rows.*.estimated_days' => 'estimate']);

        return [
            'name' => $data['name'], 'currency_code' => $data['currency_code'], 'countries' => array_values($data['countries']),
            'delivery' => array_map(fn ($row) => ['name' => $row['name'], 'cost' => round((float) $row['cost'], 2), 'estimated_days' => $row['estimated_days']], array_values($data['rows'])),
        ];
    }
}
