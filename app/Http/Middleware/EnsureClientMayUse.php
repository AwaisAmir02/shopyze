<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** client.permission:orders - only for the owner and staff who may use one of the named areas. */
class EnsureClientMayUse
{
    public function handle(Request $request, Closure $next, string ...$areas): Response
    {
        abort_unless(auth('client')->user()?->mayUse(...$areas), 403, 'You do not have access to this part of the store. Ask the store owner.');

        return $next($request);
    }
}
