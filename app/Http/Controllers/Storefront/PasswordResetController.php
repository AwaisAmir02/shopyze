<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Auth\PasswordResetController as BasePasswordResetController;

class PasswordResetController extends BasePasswordResetController
{
    protected function broker(): string
    {
        return 'customers';
    }

    protected function routePrefix(): string
    {
        return 'storefront.';
    }

    protected function requestView(): string
    {
        return 'storefront.auth.forgot-password';
    }

    protected function resetView(): string
    {
        return 'storefront.auth.reset-password';
    }
}
