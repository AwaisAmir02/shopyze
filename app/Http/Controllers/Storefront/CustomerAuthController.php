<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerAuthController extends Controller
{
    /**
     * Show customer login form.
     */
    public function showLoginForm()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('storefront.account.index');
        }
        return view('storefront.auth.login');
    }

    /**
     * Handle customer login submission.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('storefront.account.index'))
                ->with('success', 'Successfully logged into your account!');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our customer records.',
        ])->onlyInput('email');
    }

    /**
     * Log the customer out of the application.
     */
    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('storefront.catalog.index')
            ->with('success', 'Logged out successfully.');
    }
}
