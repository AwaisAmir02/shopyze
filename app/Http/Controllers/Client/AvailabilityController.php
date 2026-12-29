<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ClientUser;
use App\Models\StaffHours;
use App\Models\StaffTimeOff;
use App\Support\StoreTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** When each person takes appointments. For the owner only. */
class AvailabilityController extends Controller
{
    /** Stretches of a day: before and after a break. */
    public const PARTS = 2;

    public function edit(Request $request)
    {
        $people = ClientUser::orderBy('id')->get();
        $person = $people->firstWhere('id', (int) $request->query('person')) ?? $people->first();
        $hours = [];
        foreach ($person->hours()->orderBy('starts_at')->get() as $row) {
            $hours[$row->weekday][] = ['from' => substr($row->starts_at, 0, 5), 'to' => substr($row->ends_at, 0, 5)];
        }

        return view('client.bookings.availability', [
            'people' => $people, 'person' => $person, 'hours' => $hours,
            'timeOff' => $person->timeOff()->where('to_date', '>=', now(StoreTime::zone())->toDateString())->orderBy('from_date')->get()
                ->map(fn ($row) => ['from' => $row->from_date->toDateString(), 'to' => $row->to_date->toDateString()])->all(),
        ]);
    }

    public function timezone(Request $request)
    {
        app('tenant')->update($request->validate(['timezone' => 'required|timezone:all']));

        return back()->with('success', 'Saved. Opening hours are in ' . StoreTime::name() . '.');
    }

    public function hours(Request $request, ClientUser $user)
    {
        $data = $request->validate([
            'hours' => 'required|array:1,2,3,4,5,6,7',
            'hours.*' => 'array|max:' . self::PARTS,
            'hours.*.*.from' => 'nullable|date_format:H:i|required_with:hours.*.*.to',
            'hours.*.*.to' => 'nullable|date_format:H:i|required_with:hours.*.*.from',
        ], ['hours.*.*.*.required_with' => 'Fill in both times, or leave both empty.'])['hours'];

        $rows = [];
        foreach ($data as $weekday => $parts) {
            $parts = collect($parts)->filter(fn ($part) => ! empty($part['from']))->sortBy('from')->values();
            foreach ($parts as $i => $part) {
                if ($part['from'] >= $part['to'] || ($i && $parts[$i - 1]['to'] > $part['from'])) {
                    return back()->withInput()->withErrors(['hours' => StaffHours::WEEKDAYS[$weekday] . ': each time has to end after it starts, and they may not overlap.']);
                }
                $rows[] = ['weekday' => $weekday, 'starts_at' => $part['from'], 'ends_at' => $part['to']];
            }
        }
        DB::transaction(function () use ($user, $rows) {
            $user->hours()->delete();
            $user->hours()->createMany($rows);
            // These hours are meant on the clock that was shown, also when the store's currency changes later.
            app('tenant')->update(['timezone' => StoreTime::zone()]);
        });
        ActivityLog::log('availability.changed', "Changed the opening hours of {$user->name}", $user);

        return back()->with('success', "Opening hours of {$user->name} saved. Appointments that are booked stay as they are.");
    }

    public function timeOff(Request $request, ClientUser $user)
    {
        $rows = $request->validate([
            'rows' => 'nullable|array|max:50',
            'rows.*.from' => 'required|date_format:Y-m-d',
            'rows.*.to' => 'required|date_format:Y-m-d|after_or_equal:rows.*.from',
        ], ['rows.*.to.after_or_equal' => 'The last day off can not be before the first.'], ['rows.*.from' => 'first day', 'rows.*.to' => 'last day'])['rows'] ?? [];
        DB::transaction(function () use ($user, $rows) {
            $user->timeOff()->delete();
            $user->timeOff()->createMany(array_map(fn ($row) => ['from_date' => $row['from'], 'to_date' => $row['to']], array_values($rows)));
        });

        return back()->with('success', "Days off of {$user->name} saved. Appointments that are booked stay as they are.");
    }
}
