<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Auth\PasswordResetController as BasePasswordResetController;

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
}
