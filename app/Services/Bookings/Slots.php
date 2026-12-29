<?php

namespace App\Services\Bookings;

use App\Models\Booking;
use App\Models\Product;
use App\Models\StaffHours;
use App\Models\StaffTimeOff;
use App\Support\StoreTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The times at which a service can be booked. Each stretch of someone's
 * opening hours is cut into pieces as long as the service; what overlaps an
 * appointment, a day off or the next hour is left out.
 */
final class Slots
{
    /** How far ahead shoppers can book. */
    public const DAYS = 60;
    /** An appointment can't start sooner than this. */
    public const NOTICE_MINUTES = 60;

    /**
     * @param Collection<int, \App\Models\ClientUser> $staff
     * @param string|null $only one day (2027-01-04) instead of all
     * @return array<int, array<string, list<CarbonImmutable>>> person => day on the store's calendar => starts
     */
    public static function of(Product $service, Collection $staff, ?string $only = null): array
    {
        $zone = StoreTime::zone();
        $today = CarbonImmutable::today($zone);
        $last = $today->addDays(self::DAYS);
        $first = $today;
        if ($only !== null) {
            $first = $last = CarbonImmutable::parse($only, $zone)->startOfDay();
        }
        $minutes = (int) $service->duration_minutes;
        if ($minutes < 1 || $staff->isEmpty() || $first->lt($today) || $last->gt($today->addDays(self::DAYS))) {
            return [];
        }

        $ids = $staff->modelKeys();
        $hours = StaffHours::whereIn('client_user_id', $ids)->orderBy('starts_at')->get()->groupBy(['client_user_id', 'weekday']);
        $off = StaffTimeOff::whereIn('client_user_id', $ids)->where('to_date', '>=', $first->toDateString())->get()->groupBy('client_user_id');
        $booked = Booking::active()->between($first->utc(), $last->addDay()->utc())->whereIn('client_user_id', $ids)->get(['client_user_id', 'starts_at', 'ends_at'])->groupBy('client_user_id');
        $earliest = CarbonImmutable::now()->addMinutes(self::NOTICE_MINUTES);

        $slots = [];
        foreach ($ids as $id) {
            for ($day = $first; $day->lte($last); $day = $day->addDay()) {
                $date = $day->toDateString();
                if ($off->get($id)?->contains(fn ($free) => $free->from_date->toDateString() <= $date && $free->to_date->toDateString() >= $date)) {
                    continue;
                }
                foreach ($hours->get($id)?->get($day->isoWeekday()) ?? [] as $open) {
                    $closes = CarbonImmutable::parse("{$date} {$open->ends_at}", $zone);
                    for ($start = CarbonImmutable::parse("{$date} {$open->starts_at}", $zone); ($end = $start->addMinutes($minutes))->lte($closes); $start = $end) {
                        if ($start->gte($earliest) && ! $booked->get($id)?->contains(fn ($b) => $b->starts_at->lt($end) && $b->ends_at->gt($start))) {
                            $slots[$id][$date][] = $start;
                        }
                    }
                }
            }
        }

        return $slots;
    }
}
