<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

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
                ->with('success', __('Successfully logged into your account!'));
        }

        return back()->withErrors([
            'email' => __('The provided credentials do not match our customer records.'),
        ])->onlyInput('email');
    }

    /**
     * Show the customer registration form.
     */
    public function showRegistrationForm()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('storefront.account.index');
        }

        return view('storefront.auth.register');
    }

    /**
     * Create a customer account for the current store and sign it in.
     */
    public function register(Request $request)
    {
        $tenantId = app('tenant')->id;

        $request->merge(['email' => strtolower((string) $request->input('email'))]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                // Emails are unique per store, not across the platform.
                Rule::unique('customers', 'email')->where('tenant_id', $tenantId),
            ],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            // Guest checkout creates an account without a usable password, so
            // point returning guests at password reset to claim it.
            'email.unique' => __('An account with this email already exists. If you have ordered here as a guest before, use "Forgot your password?" on the sign-in page to set a password.'),
        ]);

        $customer = Customer::create([
            'tenant_id' => $tenantId,
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'), // hashed by the model cast
        ]);

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('storefront.account.index')
            ->with('success', __('Welcome! Your account has been created.'));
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
            ->with('success', __('Logged out successfully.'));
    }
}
