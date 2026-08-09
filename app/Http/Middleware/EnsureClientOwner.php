<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientOwner
{
    /**
     * Restrict a whole client-admin route group to the store Owner role.
     * Staff accounts are blocked with a 403 before the controller runs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth('client')->user()?->hasRole('Owner')) {
            abort(403, 'This area is restricted to the store owner.');
        }

        return $next($request);
    }
}
