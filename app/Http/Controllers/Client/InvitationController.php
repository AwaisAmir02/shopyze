<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ClientUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The page behind an invitation link: choose a password, then sign in. */
class InvitationController extends Controller
{
    public function show(Request $request, int $user)
    {
        return view('client.auth.invitation', ['user' => $this->invited($request, $user), 'action' => $request->getRequestUri()]);
    }

    public function accept(Request $request, int $user)
    {
        $user = $this->invited($request, $user);
        if (! $user) {
            return $this->show($request, 0);
        }
        $request->validate(['password' => 'required|string|min:8|confirmed']);

        $user->update(['password' => $request->input('password')]); // also ends the invitation
        Auth::guard('client')->login($user);
        $request->session()->regenerate();
        ActivityLog::log('staff.joined', "{$user->name} accepted the invitation", $user, $user);

        return redirect()->route('client.dashboard')->with('success', 'Welcome! You can sign in with your email and this password from now on.');
    }

    /** Null when the link is changed, old, replaced or used. */
    private function invited(Request $request, int $id): ?ClientUser
    {
        $user = $request->hasValidSignature(absolute: false) ? ClientUser::whereNotNull('invited_at')->find($id) : null;

        return $user && hash_equals($user->invitationKey(), (string) $request->query('key')) ? $user : null;
    }
}
