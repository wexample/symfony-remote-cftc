<?php

namespace Wexample\SymfonyRemoteCftc\Helper;

use DateTimeImmutable;

/**
 * The days the American federal offices are closed, which put the CFTC's
 * reports off.
 */
final class FederalHolidayHelper
{
    /** Closed by an order of the president, up to the last report whose release has to be worked out. */
    private const array CLOSED_BY_ORDER = [
        '2001-12-24', '2003-12-26', '2004-06-11', '2007-01-02', '2007-12-24', '2008-12-26',
        '2012-12-24', '2014-12-26', '2018-12-05', '2018-12-24', '2019-12-24', '2020-12-24',
    ];

    /** Always on the same day of the week. */
    private const array MOVING = [
        'third monday of january', 'third monday of february', 'last monday of may',
        'first monday of september', 'second monday of october', 'fourth thursday of november',
    ];

    /** Always on the same date, by the year it was first kept; one falling on a weekend closes the working day beside it. */
    private const array FIXED = ['01-01' => 0, '06-19' => 2021, '07-04' => 0, '11-11' => 0, '12-25' => 0];

    public static function isWorkingDay(DateTimeImmutable $day): bool
    {
        return $day->format('N') < 6 && ! self::isHoliday($day);
    }

    /**
     * The working day that comes $count working days after $day.
     */
    public static function addWorkingDays(
        DateTimeImmutable $day,
        int $count
    ): DateTimeImmutable {
        while ($count > 0) {
            $day = $day->modify('+1 day');
            $count -= self::isWorkingDay($day) ? 1 : 0;
        }

        return $day;
    }

    private static function isHoliday(DateTimeImmutable $day): bool
    {
        $date = $day->format('Y-m-d');

        if (in_array($date, self::CLOSED_BY_ORDER, true)) {
            return true;
        }

        foreach (self::MOVING as $holiday) {
            if ($date === new DateTimeImmutable($holiday.' '.$day->format('Y'))->format('Y-m-d')) {
                return true;
            }
        }

        // The day itself, or the Saturday or Sunday it stands for.
        $kept = [$day, ...match ($day->format('N')) {
            '1' => [$day->modify('-1 day')],
            '5' => [$day->modify('+1 day')],
            default => [],
        }];

        foreach ($kept as $holiday) {
            $since = self::FIXED[$holiday->format('m-d')] ?? null;

            if (null !== $since && $since <= (int) $holiday->format('Y')) {
                return true;
            }
        }

        return false;
    }
}
