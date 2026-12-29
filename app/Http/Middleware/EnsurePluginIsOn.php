<?php

namespace App\Http\Middleware;

use App\Plugins\PluginRegistry;
use App\Plugins\StorePlugins;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A plugin's own screens ("plugin:<key>") are there only while the store has it on. */
class EnsurePluginIsOn
{
    public function __construct(private PluginRegistry $registry, private StorePlugins $store)
    {
    }

    public function handle(Request $request, Closure $next, string $key): Response
    {
        $plugin = $this->registry->find($key);
        abort_unless($plugin && $this->store->isOn($plugin), 404);

        return $next($request);
    }
}
