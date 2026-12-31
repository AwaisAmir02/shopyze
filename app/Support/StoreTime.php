<?php

namespace App\Support;

use App\Models\Tenant;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** The clock on the wall of a store. Times are kept in UTC and shown on it. */
final class StoreTime
{
    /** What a store starts with, going by its currency, until the owner chooses. */
    private const GUESS = [
        'PKR' => 'Asia/Karachi', 'INR' => 'Asia/Kolkata', 'BDT' => 'Asia/Dhaka', 'AED' => 'Asia/Dubai', 'SAR' => 'Asia/Riyadh',
        'GBP' => 'Europe/London', 'EUR' => 'Europe/Berlin',
    ];

    public static function zone(?Tenant $tenant = null): string
    {
        $tenant ??= app('tenant');

        return $tenant->timezone ?: (self::GUESS[Currency::current($tenant)] ?? 'UTC');
    }

    /** "Mon, Jan 4, 2027 at 9:30 AM" */
    public static function format(CarbonInterface $time, ?Tenant $tenant = null, string $format = 'D, M j, Y \a\t g:i A'): string
    {
        return $time->copy()->setTimezone(self::zone($tenant))->format($format);
    }

    /** The same in the language of the page; format() is always English, for emails and the dashboard. */
    public static function shown(CarbonInterface $time, ?string $format = null): string
    {
        return $time->copy()->setTimezone(self::zone())->translatedFormat($format ?? __('D, M j, Y \a\t g:i A'));
    }

    /** The date in the store, as a day without a zone. */
    public static function today(?Tenant $tenant = null): Carbon
    {
        return Carbon::parse(now(self::zone($tenant))->toDateString());
    }

    /** "1 h 30 min" */
    public static function length(int $minutes): string
    {
        return implode(' ', array_filter([intdiv($minutes, 60) ? intdiv($minutes, 60) . ' h' : '', $minutes % 60 ? $minutes % 60 . ' min' : '']));
    }

    /** The same in the language of the page. */
    public static function shownLength(int $minutes): string
    {
        return strtr(self::length($minutes), [' h' => ' ' . __('h'), ' min' => ' ' . __('min')]);
    }

    /** "Karachi time" */
    public static function name(?Tenant $tenant = null): string
    {
        $zone = self::zone($tenant);

        return $zone === 'UTC' ? 'UTC' : str_replace('_', ' ', substr(strrchr('/' . $zone, '/'), 1)) . ' time';
    }
}
