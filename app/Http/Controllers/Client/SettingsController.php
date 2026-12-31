<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Market;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Models\ActivityLog;
use App\Services\Payments\SafepayGateway;
use App\Support\RichText;
use App\Support\Currency;
use App\Support\StoreLanguage;
use App\Support\WhatsApp;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    /** The screens of the settings: address => name. */
    public const SECTIONS = ['general' => 'General', 'payments' => 'Payments', 'shipping' => 'Shipping', 'markets' => 'Markets', 'tax' => 'Tax', 'domains' => 'Store address'];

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

    /** The store's own Safepay account (owner only). */
    public function payments(Request $request, Http $http)
    {
        abort_unless(auth('client')->user()?->isOwner(), 403, 'Only the store owner can change this.');

        $tenant = app('tenant');
        $saved = $tenant->payment_keys ?? [];
        $rule = fn (string $key) => [empty($saved[$key]) ? 'required' : 'nullable', 'string', 'max:500', 'regex:/^\S+$/'];
        $data = $request->validate([
            'environment' => 'required|in:sandbox,production',
            'api_key' => $rule('api_key'), 'secret_key' => $rule('secret_key'), 'webhook_secret' => $rule('webhook_secret'),
        ], ['*.regex' => 'A key has no spaces. Copy it again.'], ['api_key' => 'public key', 'webhook_secret' => 'webhook shared secret']);
        if ($saved && $data['environment'] !== $saved['environment'] && (empty($data['api_key']) || empty($data['secret_key']) || empty($data['webhook_secret']))) {
            throw ValidationException::withMessages(['environment' => 'Sandbox and live have different keys. Enter all three.']);
        }
        $keys = array_filter($data) + $saved;

        try {
            $isKnown = (new SafepayGateway($http, $keys))->acceptsKeys();
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['secret_key' => 'Safepay could not be reached to check the keys. Please try again in a moment.']);
        }
        if (! $isKnown) {
            throw ValidationException::withMessages(['secret_key' => 'Safepay does not accept this secret key. Check that it is the ' . ($keys['environment'] === 'production' ? 'live' : 'sandbox') . ' one.']);
        }
        $tenant->forceFill(['payment_keys' => $keys])->save();
        ActivityLog::log('settings.payments', 'Saved the Safepay keys (' . $keys['environment'] . ')', $tenant);

        return redirect()->route('client.settings.index', 'payments')->with('success', $keys['environment'] === 'production'
            ? 'Saved. Shoppers can now pay online.' : 'Saved. While you are signed in here, you can try it at your own checkout.');
    }

    public function removePayments()
    {
        abort_unless(auth('client')->user()?->isOwner(), 403, 'Only the store owner can change this.');
        app('tenant')->forceFill(['payment_keys' => null])->save();
        ActivityLog::log('settings.payments', 'Removed the Safepay keys', app('tenant'));

        return redirect()->route('client.settings.index', 'payments')->with('success', 'Online payment is off.');
    }

    /** The number of the chat button on the storefront. Empty takes the button away. */
    public function whatsApp(Request $request)
    {
        $text = trim((string) $request->validate(['whatsapp' => 'nullable|string|max:255'])['whatsapp']);
        $tenant = app('tenant');
        // Another link, such as that of a group, can stay as it is.
        $url = $text === '' ? null : ($text === $tenant->whatsapp_url ? $text : WhatsApp::url($text));
        if ($text !== '' && $url === null) {
            throw ValidationException::withMessages(['whatsapp' => 'Enter the whole number with its country code, for example +92 300 1234567.']);
        }
        $tenant->update(['whatsapp_url' => $url]);
        ActivityLog::log('settings.whatsapp', $url ? "WhatsApp: {$url}" : 'Removed the WhatsApp number', $tenant);

        return redirect()->to(route('client.settings.index') . '#whatsapp')->with('success', $url ? 'WhatsApp saved.' : 'The WhatsApp button is off.');
    }

    /** The languages of the storefront. */
    public function languages(Request $request)
    {
        $data = $request->validate([
            'language' => ['required', Rule::in(array_keys(StoreLanguage::ALL))],
            'second_language' => ['nullable', 'different:language', Rule::in(array_keys(StoreLanguage::ALL))],
        ], ['second_language.different' => 'Choose another language than the first one, or none.']);
        $tenant = app('tenant');
        $tenant->update($data + ['second_language' => null]);
        $names = implode(' and ', array_map(fn ($code) => StoreLanguage::ALL[$code][2], StoreLanguage::of($tenant)));
        ActivityLog::log('settings.languages', "Storefront languages: {$names}", $tenant);

        return redirect()->to(route('client.settings.index') . '#languages')->with('success', "Saved. Your storefront is in {$names}.");
    }

    /** Whether shoppers who left at checkout are reminded without anybody doing it (checkouts:remind). */
    public function checkoutReminder(Request $request)
    {
        $isOn = $request->boolean('auto_checkout_reminder');
        app('tenant')->update(['auto_checkout_reminder' => $isOn]);
        ActivityLog::log('settings.checkout_reminder', 'Automatic checkout reminder ' . ($isOn ? 'on' : 'off'), app('tenant'));

        return redirect()->to(route('client.settings.index') . '#checkout-reminder')->with('success', $isOn
            ? 'Saved. Shoppers who leave at checkout get a reminder after an hour.' : 'Saved. Reminders only go out when you send them.');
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
        $hadOthers = Currency::extras() !== [];
        $tenant->update(['currency_code' => $data['currency_code']]);

        if ($old !== $data['currency_code']) {
            // The rates were for one unit of the old currency.
            $tenant->update(['currencies' => null]);
            ActivityLog::log('settings.currency', "Changed store currency from {$old} to {$data['currency_code']}", $tenant);
        }

        return redirect()->route('client.settings.index')->with('success', 'Currency set to ' . $data['currency_code'] . '. Prices now show as ' . Currency::format(1500, $data['currency_code']) . '.'
            . ($hadOthers && $old !== $data['currency_code'] ? ' Enter the rates of your other currencies again' . (Market::exists() ? ': until then your markets are off.' : '.') : ''));
    }

    /** The other currencies shoppers can see prices in, with the store's own rates (owner only). */
    public function currencies(Request $request)
    {
        abort_unless(auth('client')->user()?->hasRole('Owner'), 403, 'Only the store owner can change the currencies.');

        $others = array_values(array_diff(Currency::codes(), [Currency::current()]));
        $rows = $request->validate([
            'currencies' => ['required', 'array:' . implode(',', $others)],
            'currencies.*.on' => 'nullable|boolean',
            'currencies.*.rate' => 'required_if_accepted:currencies.*.on|nullable|numeric|min:0.000001|max:1000000',
            'currencies.*.round' => ['nullable', Rule::in(array_map('strval', array_keys(Currency::ROUNDING)))],
        ], ['currencies.*.rate.required_if_accepted' => 'Enter a rate for every currency you ticked.'])['currencies'];

        $extras = array_map(
            fn ($row) => ['rate' => (float) $row['rate'], 'round' => (float) ($row['round'] ?? 0.01)],
            array_filter($rows, fn ($row) => ! empty($row['on']))
        );
        $needed = Market::whereNotIn('currency_code', [Currency::current(), ...array_keys($extras)])->get();
        // One that has no rate now is off already.
        if ($inUse = $needed->first(fn ($market) => $market->isUsable())) {
            throw ValidationException::withMessages(['currencies' => "The market {$inUse->name} sells in {$inUse->currency_code}, so it needs a rate. Change that market first."]);
        }
        app('tenant')->update(['currencies' => $extras ?: null]);
        ActivityLog::log('settings.currencies', 'Other currencies: ' . (implode(', ', array_keys($extras)) ?: 'none'), app('tenant'));

        return redirect()->to(route('client.settings.index') . '#currencies')->with('success', $extras
            ? 'Saved. Shoppers can now choose ' . implode(', ', Currency::choices()) . '.'
            : 'Saved. Prices are shown in ' . Currency::current() . ' only.');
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

    /** In how many days shoppers can return something. Only what product pages say; empty says nothing. */
    public function returns(Request $request)
    {
        $days = $request->validateWithBag('returns', ['return_days' => 'nullable|integer|min:1|max:365'], [], ['return_days' => 'number of days'])['return_days'] ?? null;
        app('tenant')->update(['return_days' => $days]);
        ActivityLog::log('settings.returns', $days ? "Days to return: {$days}" : 'Removed the days to return', app('tenant'));

        return redirect()->to(route('client.settings.index', 'shipping') . '#returns')->with('success', $days
            ? "Saved. Product pages say {$days}-day returns." : 'Saved. Product pages say nothing about returns.');
    }

    /** The text of the tab "Shipping & Returns" on every product page. Empty: no tab. */
    public function shippingInfo(Request $request)
    {
        $html = RichText::sanitize($request->validateWithBag('shipping_info', ['shipping_info' => 'nullable|string|max:20000'], [], ['shipping_info' => 'text'])['shipping_info'] ?? '');
        $isBlank = RichText::isBlank($html);
        app('tenant')->update(['shipping_info' => $isBlank ? null : $html]);
        ActivityLog::log('settings.shipping_info', $isBlank ? 'Removed the shipping and returns text' : 'Changed the shipping and returns text', app('tenant'));

        return redirect()->to(route('client.settings.index', 'shipping') . '#shipping-info')->with('success', $isBlank
            ? 'Saved. Product pages have no Shipping & Returns tab.' : 'Saved. Every product page has the tab Shipping & Returns.');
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
