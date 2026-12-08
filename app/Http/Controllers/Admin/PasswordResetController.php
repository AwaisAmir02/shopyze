<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\PasswordResetController as BasePasswordResetController;

class PasswordResetController extends BasePasswordResetController
{
    protected function broker(): string
    {
        return 'admins';
    }

    protected function routePrefix(): string
    {
        return 'admin.';
    }

    protected function requestView(): string
    {
        return 'admin.auth.forgot-password';
    }

    protected function resetView(): string
    {
        return 'admin.auth.reset-password';
    }
}
