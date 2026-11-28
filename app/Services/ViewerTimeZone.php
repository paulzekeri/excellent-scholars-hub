<?php

namespace App\Services;

use Carbon\Carbon;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * The clock of the person looking at the screen.
 *
 * Class times are stored on the school clock (config('app.timezone')), so a
 * session fixed for 1:00 pm WAT must read 7:00 am for a learner in Toronto.
 * Every screen therefore converts a stored moment with localize() before it is
 * formatted.
 *
 * The viewer's own choice on their profile wins. Otherwise the browser sends
 * the zone it detected in the `esh_tz` cookie (public JavaScript in
 * layouts/app.blade.php), and the school clock is the last resort.
 */
class ViewerTimeZone
{
    /** Written by the browser with Intl.DateTimeFormat().resolvedOptions().timeZone. */
    public const COOKIE = 'esh_tz';

    /** @var array<int, string>|null */
    private static ?array $identifiers = null;

    /**
     * The timezone identifier to display times in, e.g. "America/Toronto".
     */
    public static function name(): string
    {
        $user = auth()->user();

        if ($user && self::isValid($user->timezone)) {
            return (string) $user->timezone;
        }

        $cookie = rawurldecode((string) request()->cookie(self::COOKIE));

        if (self::isValid($cookie)) {
            return $cookie;
        }

        return self::school();
    }

    /** The school's own clock — the timezone the schedules are saved in. */
    public static function school(): string
    {
        return (string) (config('app.timezone') ?: 'UTC');
    }

    /** True when the viewer is reading times on the school clock (Lagos by default). */
    public static function isSchoolClock(): bool
    {
        return self::name() === self::school();
    }

    public static function isValid($timezone): bool
    {
        if (! is_string($timezone) || trim($timezone) === '') {
            return false;
        }

        if (self::$identifiers === null) {
            self::$identifiers = DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC);
        }

        return in_array($timezone, self::$identifiers, true);
    }

    /**
     * Move a stored (school clock) moment onto the viewer's clock.
     *
     * @param  \DateTimeInterface|string|null  $moment
     */
    public static function localize($moment): Carbon
    {
        if ($moment instanceof Carbon) {
            $carbon = $moment->copy();
        } elseif ($moment instanceof DateTimeInterface) {
            $carbon = Carbon::instance($moment);
        } else {
            $carbon = Carbon::parse((string) $moment);
        }

        return $carbon->setTimezone(self::name());
    }

    /**
     * "Africa/Lagos (UTC+01:00)" — printed next to a timetable so the reader
     * knows which clock the times are on.
     */
    public static function label(?string $timezone = null): string
    {
        $timezone = self::isValid($timezone) ? (string) $timezone : self::name();

        $zone = new DateTimeZone($timezone);
        $offset = $zone->getOffset(new DateTimeImmutable('now', $zone));
        $sign = $offset < 0 ? '-' : '+';
        $offset = abs($offset);

        return $timezone . ' (UTC' . $sign
            . sprintf('%02d:%02d', intdiv($offset, 3600), intdiv($offset % 3600, 60)) . ')';
    }

    /**
     * Every timezone, grouped by region, for the profile picker.
     *
     * @return array<string, array<string, string>> region => [identifier => label]
     */
    public static function groupedOptions(): array
    {
        $groups = [];

        foreach (DateTimeZone::listIdentifiers() as $identifier) {
            $region = str_contains($identifier, '/') ? explode('/', $identifier)[0] : 'Other';
            $groups[$region][$identifier] = self::label($identifier);
        }

        return $groups;
    }
}
