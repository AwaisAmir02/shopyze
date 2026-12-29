<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\PluginNotPurchased;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PluginPurchase;
use App\Plugins\Plugin;
use App\Plugins\PluginCheckout;
use App\Plugins\PluginRegistry;
use App\Plugins\PluginSales;
use App\Plugins\StorePlugins;
use App\Services\Payments\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

/** The owner's Plugins screen: buy plugins, turn them on or off and edit their settings. */
class PluginController extends Controller
{
    public function __construct(private PluginRegistry $registry, private StorePlugins $store)
    {
    }

    /** Every plugin the store can use or buy. */
    public function index(PluginSales $sales)
    {
        $locked = $sales->locked(app('tenant'));

        return view('client.plugins.index', [
            'plugins' => array_filter($this->registry->all(), fn (Plugin $plugin) => $locked[$plugin->key()]->is_for_sale ?? true),
            'names' => array_map(fn (Plugin $plugin) => $plugin->name(), $this->registry->all()),
            'store' => $this->store,
            'locked' => $locked,
            'purchases' => PluginPurchase::latest('id')->get(),
        ]);
    }

    public function toggle(Request $request, string $plugin)
    {
        $plugin = $this->find($plugin);
        $on = (bool) $request->validate(['on' => 'required|boolean'])['on'];

        if ($on !== $this->store->isOn($plugin)) {
            try {
                $this->store->turn($plugin, $on);
            } catch (PluginNotPurchased $e) {
                return $this->back('error', $e->getMessage());
            }
            ActivityLog::log($on ? 'plugin.enabled' : 'plugin.disabled', "Turned {$plugin->name()} " . ($on ? 'on' : 'off'), app('tenant'));
        }

        return $this->back('success', "{$plugin->name()} is " . ($on ? 'on.' : 'off.'));
    }

    /** Send the owner to the payment gateway. */
    public function buy(PluginSales $sales, PluginCheckout $checkout, string $plugin)
    {
        $plugin = $this->find($plugin);
        $tenant = app('tenant');

        try {
            $checkout->confirmUnpaid($tenant, $plugin->key());
            if ($sales->mayUse($tenant, $plugin)) {
                return $this->back('success', "You can already use {$plugin->name()}.");
            }

            $listing = $sales->locked($tenant)[$plugin->key()];
            if (! $listing->is_for_sale) {
                return $this->back('error', "{$plugin->name()} is not for sale.");
            }

            return redirect()->away($checkout->start($tenant, $plugin, $listing,
                fn (PluginPurchase $purchase) => route('client.plugins.return', $purchase->id)));
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'The payment could not be started. Please try again later.');
        }
    }

    /** Back from the gateway. Nothing in the address counts: the gateway is asked whether it was paid. */
    public function return(PluginCheckout $checkout, int $purchase)
    {
        $purchase = PluginPurchase::findOrFail($purchase);
        $plugin = $this->registry->find($purchase->product_key);
        $name = $plugin?->name() ?? $purchase->product_key;

        try {
            $status = $checkout->confirm($purchase);
        } catch (Throwable $e) {
            report($e);
            $status = PaymentStatus::Pending;
        }

        return match ($status) {
            PaymentStatus::Paid => $this->back('success', "{$name} is yours" . ($plugin && $this->store->isOn($plugin) ? ', and it is on.' : '.')),
            PaymentStatus::Pending => $this->back('info', "The payment for {$name} is not confirmed yet. If you paid, it turns on by itself as soon as it is. If you left without paying, you can buy it again."),
            PaymentStatus::Failed => $this->back('error', "The payment for {$name} did not go through. You can try again."),
            PaymentStatus::Refunded => $this->back('error', "The payment for {$name} was refunded."),
        };
    }

    public function edit(string $plugin)
    {
        $plugin = $this->findWithSettings($plugin);

        return view('client.plugins.edit', ['plugin' => $plugin, 'settings' => $this->store->settings($plugin)]);
    }

    public function update(Request $request, string $plugin)
    {
        $plugin = $this->findWithSettings($plugin);
        $input = $plugin->prepare($request->only(array_keys($plugin->defaults())));

        $this->store->saveSettings($plugin, Validator::validate($input, $plugin->rules(), $plugin->messages()));
        ActivityLog::log('plugin.updated', "Updated the {$plugin->name()} settings", app('tenant'));

        return redirect()->route('client.plugins.edit', $plugin->key())->with('success', 'Settings saved.');
    }

    private function back(string $level, string $message)
    {
        return redirect()->route('client.plugins.index')->with($level, $message);
    }

    private function find(string $key): Plugin
    {
        return $this->registry->find($key) ?? abort(404);
    }

    /** The settings screen is there only while the plugin is on. */
    private function findWithSettings(string $key): Plugin
    {
        $plugin = $this->find($key);
        abort_unless($plugin->settingsView() && $this->store->isOn($plugin), 404);

        return $plugin;
    }
}
