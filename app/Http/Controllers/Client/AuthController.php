<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\OneTimeSignIn;
use App\Support\SetupGuide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Show the client login form.
     */
    public function showLoginForm()
    {
        if (Auth::guard('client')->check()) {
            return redirect()->route('client.dashboard');
        }
        return view('client.auth.login');
    }

    /**
     * Handle the client login.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Attempt authentication using the client guard
        if (Auth::guard('client')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended($this->home())->with('success', 'Logged in to store dashboard.');
        }

        throw ValidationException::withMessages([
            'email' => __('The provided credentials do not match our records.'),
        ]);
    }

    /** Arriving from signup or from the store's former address, signed in there (OneTimeSignIn). */
    public function signIn(Request $request, string $token)
    {
        $arrival = OneTimeSignIn::use($token, app('tenant'));
        if (! $arrival) {
            return redirect()->route('client.login')->with('error', 'That link was used already or is too old. Please log in.');
        }
        Auth::guard('client')->login($arrival['user']);
        $request->session()->regenerate();

        // Only from the dashboard: who was on their way somewhere else gets there.
        $to = $arrival['to'] === route('client.dashboard', [], false) ? $this->home() : $arrival['to'];

        return redirect($to)->with('success', $arrival['message']);
    }

    /** Where somebody who just signed in starts. */
    private function home(): string
    {
        return route(SetupGuide::asksForLook(app('tenant'), auth('client')->user()) ? 'client.setup.look' : 'client.dashboard');
    }

    /**
     * Log the client user out.
     */
    public function logout(Request $request)
    {
        Auth::guard('client')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('client.login')->with('success', 'Logged out successfully.');
    }
}
