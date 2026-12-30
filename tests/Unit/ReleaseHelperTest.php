<?php

namespace Wexample\SymfonyRemoteCftc\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyRemoteCftc\Helper\ReleaseHelper;

class ReleaseHelperTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}> the day described, the release in UTC
     */
    public static function provideReports(): iterable
    {
        yield 'a Tuesday, out on Friday in summer' => ['2026-07-07', '2026-07-10 19:30'];
        yield 'a Tuesday, out on Friday in winter' => ['2026-02-03', '2026-02-06 20:30'];
        yield 'Thanksgiving puts it off to Monday' => ['2011-11-22', '2011-11-28 20:30'];
        yield 'Christmas and the day after, closed by order' => ['2014-12-23', '2014-12-30 20:30'];
        yield 'the fourth of July kept on the Friday before' => ['2015-06-30', '2015-07-06 19:30'];
        yield 'Christmas on a Tuesday, a Monday described' => ['2007-12-24', '2007-12-28 20:30'];
        yield 'the twenty-fourth closed by order' => ['2020-12-21', '2020-12-28 20:30'];
        yield 'a holiday kept for the first time' => ['2021-06-15', '2021-06-21 19:30'];
        yield 'the same day the year before, not yet one' => ['2020-06-16', '2020-06-19 19:30'];
        yield 'held back by the closing of 2018' => ['2018-12-24', '2019-02-01 20:30'];
        yield 'the last one held back' => ['2019-02-26', '2019-03-05 20:30'];
        yield 'back to its turn' => ['2019-03-05', '2019-03-08 20:30'];
        yield 'held back by the closing of 2013' => ['2013-10-01', '2013-10-25 19:30'];
        yield 'out every two weeks: a week later at most' => ['1995-03-07', '1995-03-17 20:30'];
        yield 'monthly: by the 12th of the next month' => ['1986-01-15', '1986-02-12 20:30'];
    }

    #[DataProvider('provideReports')]
    public function testAReportIsDatedByItsRelease(
        string $day,
        string $release
    ): void {
        $this->assertSame($release, ReleaseHelper::releaseOf(new DateTimeImmutable($day))->format('Y-m-d H:i'));
    }
}
