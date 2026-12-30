<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Auth\PasswordResetController as BasePasswordResetController;
use Illuminate\Contracts\Auth\Authenticatable;

class PasswordResetController extends BasePasswordResetController
{
    protected function broker(): string
    {
        return 'client_users';
    }

    protected function routePrefix(): string
    {
        return 'client.';
    }

    protected function requestView(): string
    {
        return 'client.auth.forgot-password';
    }

    protected function resetView(): string
    {
        return 'client.auth.reset-password';
    }

    /** One password for all stores of an owner. Staff have an account of their own in each store. */
    protected function passwordWasReset(Authenticatable $user): void
    {
        if ($user->isOwner()) {
            $user->tenant->organization?->sharePasswordOf($user);
        }
    }
}
