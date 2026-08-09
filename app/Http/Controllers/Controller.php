<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    /**
     * Authorize an action against a Policy using the currently authenticated
     * ClientUser (guard: client). Laravel's Gate/authorize() helpers resolve
     * against the app's default guard, which isn't 'client', so this
     * explicitly binds the right user before delegating to the real Policy.
     */
    protected function authorizeClient(string $ability, mixed $arguments = []): void
    {
        Gate::forUser(auth('client')->user())->authorize($ability, $arguments);
    }
}
