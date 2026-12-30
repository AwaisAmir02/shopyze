<?php

namespace App\Support;

use App\Models\ClientUser;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Takes somebody who is signed in, or has just signed up, on to another host:
 * the cookie of the one they are on isn't sent there. The link works once and
 * for two minutes. Only ever redirect to it; never show or email it.
 */
final class OneTimeSignIn
{
    /** @param string $route of the admin, where they arrive */
    public static function url(Tenant $store, ClientUser $user, string $route, array $parameters, string $message): string
    {
        $token = Str::random(64);
        Cache::put(self::key($token), ['store' => $store->id, 'user' => $user->id, 'to' => route($route, $parameters, false), 'message' => $message], now()->addMinutes(2));

        return TenantUrl::forTenant($store, route('client.sign-in', ['token' => $token], false));
    }

    /** @return array{user: ClientUser, to: string, message: string}|null null when it was used, is too old or isn't for this store */
    public static function use(string $token, Tenant $store): ?array
    {
        $key = self::key($token);
        $found = Cache::lock("{$key}-lock", 10)->get(fn () => Cache::pull($key));
        $user = $found && $found['store'] === $store->id ? ClientUser::where('tenant_id', $store->id)->find($found['user']) : null;

        return $user ? ['user' => $user] + $found : null;
    }

    private static function key(string $token): string
    {
        return 'one-time-sign-in:' . hash('sha256', $token);
    }
}
