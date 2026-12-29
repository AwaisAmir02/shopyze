<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Mail\Staff\StaffInvitation;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\ClientUser;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/** The people who can sign in to a store's admin. For the owner only. */
class StaffController extends Controller
{
    public const MAX_STAFF = 50;

    public function index()
    {
        return view('client.staff.index', [
            'people' => ClientUser::with('roles')->orderBy('id')->get()->sortByDesc(fn ($user) => $user->hasRole('Owner'))->values(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => is_string($request->input('email')) ? mb_strtolower(trim($request->input('email'))) : null]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', TenantRule::unique('client_users', 'email')],
        ] + self::areaRules(), self::NO_AREA + ['email.unique' => 'Someone with this email can already sign in or was invited.']);
        if (ClientUser::count() > self::MAX_STAFF) {
            return back()->withInput()->with('error', 'A store can have at most ' . self::MAX_STAFF . ' members of staff.');
        }

        $user = DB::transaction(function () use ($data) {
            $user = ClientUser::create(['name' => $data['name'], 'email' => $data['email']] + ['password' => Str::random(40)]);
            $user->forceFill(['invited_at' => now(), 'areas' => array_values($data['areas'])])->save();
            $user->assignRole(Role::firstOrCreate(['name' => 'Staff', 'guard_name' => 'client']));

            return $user;
        });
        $this->send($user);
        ActivityLog::log('staff.invited', "Invited {$user->name} ({$user->email}) as staff", $user);

        return redirect()->route('client.staff.index')->with('success', "Invitation sent to {$user->email}.");
    }

    private const NO_AREA = ['areas.required' => 'Tick at least one thing this person may work on.'];

    private static function areaRules(): array
    {
        return ['areas' => 'required|array', 'areas.*' => ['string', 'distinct', Rule::in(array_keys(ClientUser::AREAS))]];
    }

    /** What a member of staff may work on. It counts from their next click. */
    public function update(Request $request, ClientUser $user)
    {
        abort_if($user->isOwner(), 403, 'The store owner can always do everything.');
        $data = $request->validateWithBag("staff{$user->id}", self::areaRules(), self::NO_AREA);
        $user->forceFill(['areas' => array_values($data['areas'])])->save();
        ActivityLog::log('staff.access_changed', "{$user->name} may now use: " . implode(', ', array_map(fn ($area) => ClientUser::AREAS[$area][0], $user->areas)), $user);

        return back()->with('success', "Saved what {$user->name} can do.");
    }

    /** A new link; the one sent before stops working. */
    public function resend(ClientUser $user)
    {
        abort_unless($user->invited_at, 404);
        $user->forceFill(['invited_at' => $user->invited_at->max(now()->startOfSecond())->addSecond()])->save();
        $this->send($user);

        return back()->with('success', "New invitation sent to {$user->email}. The old link no longer works.");
    }

    public function destroy(ClientUser $user)
    {
        abort_if($user->hasRole('Owner'), 403, 'The store owner cannot be removed.');
        $booked = Booking::active()->where('client_user_id', $user->id)->where('ends_at', '>=', now())->count();
        $user->delete();
        ActivityLog::log('staff.removed', "Removed {$user->name} ({$user->email}) from the staff");

        $back = back()->with('success', "{$user->name} can no longer sign in.");

        return $booked ? $back->with('error', "{$user->name} had {$booked} upcoming " . Str::plural('appointment', $booked) . '. They are still in Bookings: do them yourself, or cancel their orders.') : $back;
    }

    private function send(ClientUser $user): void
    {
        Mail::to($user->email)->send(new StaffInvitation(app('tenant')->name, auth('client')->user()->name, $user->name, $user->invitationUrl()));
    }
}
