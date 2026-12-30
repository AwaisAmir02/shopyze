<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Forgot/reset password flow shared by the three portals. Each portal
 * subclass names its password broker, route-name prefix and views.
 */
abstract class PasswordResetController extends Controller
{
    /** Password broker from config/auth.php ("admins", "client_users", "customers"). */
    abstract protected function broker(): string;

    /** Route-name prefix of the portal ("admin.", "client.", "storefront."). */
    abstract protected function routePrefix(): string;

    /** View for the "send me a link" form. */
    abstract protected function requestView(): string;

    /** View for the "choose a new password" form. */
    abstract protected function resetView(): string;

    /** Anything a portal has to do once $user has a new password. */
    protected function passwordWasReset(Authenticatable $user): void
    {
    }

    public function showLinkRequestForm()
    {
        return view($this->requestView());
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::broker($this->broker())->sendResetLink(
            ['email' => strtolower($request->input('email'))]
        );

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors(['email' => __($status)]);
        }

        // Same answer whether or not the account exists, so the form can't be
        // used to discover which emails are registered.
        return back()->with('status', 'If an account exists for that email address, we have emailed a password reset link.');
    }

    public function showResetForm(Request $request, string $token)
    {
        return view($this->resetView(), [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::broker($this->broker())->reset(
            [
                'email' => strtolower($request->input('email')),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function ($user, string $password) {
                // The models' 'hashed' cast hashes the password on assignment.
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
                $this->passwordWasReset($user);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route($this->routePrefix() . 'login')
                ->with('success', 'Your password has been reset. Please sign in with your new password.');
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
