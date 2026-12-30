<?php

namespace App\Http\Controllers\Client\Plugins;

use App\Http\Controllers\Controller;
use App\Models\WebhookDelivery;
use App\Plugins\PluginRegistry;
use App\Plugins\Webhook\WebhookPlugin;

/** Custom Webhook: what was sent to the owner's address, and how it went. */
class WebhookDeliveryController extends Controller
{
    public function index(PluginRegistry $plugins)
    {
        return view('plugins.webhook.deliveries.index', ['plugin' => $plugins->find(WebhookPlugin::KEY), 'deliveries' => WebhookDelivery::latest('id')->simplePaginate(25)]);
    }

    public function test(PluginRegistry $plugins)
    {
        $isSent = $plugins->find(WebhookPlugin::KEY)->send(app('tenant'), WebhookPlugin::TEST, null, ['message' => 'It works.']);

        return $isSent
            ? redirect()->route('client.plugins.webhook.deliveries.index')->with('success', 'A test is on its way. Reload this page in a minute to see how it went.')
            : redirect()->route('client.plugins.edit', WebhookPlugin::KEY)->with('error', 'Give an address first.');
    }
}
