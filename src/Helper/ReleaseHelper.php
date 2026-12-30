<?php

namespace Wexample\SymfonyRemoteCftc\Helper;

use DateTimeImmutable;
use DateTimeZone;

/**
 * When a report came out, worked out from the day it describes: the third
 * working day after it, at 15:30 in New York — the Friday, for a Tuesday —, as
 * the CFTC says it does (`About the Commitments of Traders Reports`).
 *
 * Checked against the moments it gives since September 2022: the same day for
 * every report but those it said late. Where what it says is not precise, the
 * latest moment it allows is taken: a report is never told before it was.
 */
final class ReleaseHelper
{
    private const string TIME = '15:30';

    private const string ZONE = 'America/New_York';

    private const int WORKING_DAYS = 3;

    /** Out every two weeks, two reports together, until 2000: the first of the two a week later than its turn. */
    private const string WEEKLY_SINCE = '2001-01-01';

    /** Out on the 12th of the next month at the latest, before. */
    private const string FORTNIGHTLY_SINCE = '1992-10-01';

    /**
     * The reports the two closings of the government kept back, by the day they
     * describe (press releases 6745-13 and 7864-19). For 2013 it told the weeks,
     * not the days.
     */
    private const array LATE = [
        '2013-10-01' => '2013-10-25', '2013-10-08' => '2013-10-31', '2013-10-15' => '2013-11-01',
        '2013-10-22' => '2013-11-06', '2013-10-29' => '2013-11-07',
        '2018-12-24' => '2019-02-01', '2018-12-31' => '2019-02-05', '2019-01-08' => '2019-02-08', '2019-01-15' => '2019-02-12',
        '2019-01-22' => '2019-02-15', '2019-01-29' => '2019-02-19', '2019-02-05' => '2019-02-22', '2019-02-12' => '2019-02-26',
        '2019-02-19' => '2019-03-01', '2019-02-26' => '2019-03-05',
    ];

    /**
     * @return DateTimeImmutable in UTC
     */
    public static function releaseOf(DateTimeImmutable $day): DateTimeImmutable
    {
        $date = $day->format('Y-m-d');

        $released = match (true) {
            isset(self::LATE[$date]) => self::LATE[$date],
            $date >= self::WEEKLY_SINCE => FederalHolidayHelper::addWorkingDays($day, self::WORKING_DAYS)->format('Y-m-d'),
            $date >= self::FORTNIGHTLY_SINCE => FederalHolidayHelper::addWorkingDays($day->modify('+7 days'), self::WORKING_DAYS)->format('Y-m-d'),
            default => $day->modify('first day of next month')->format('Y-m-').'12',
        };

        return new DateTimeImmutable($released.' '.self::TIME, new DateTimeZone(self::ZONE))->setTimezone(new DateTimeZone('UTC'));
    }
}
