<?php

namespace Wexample\SymfonyRemoteCftc\Tests\Unit;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Tests\Traits\TestCase\RemoteTestCaseTrait;
use Wexample\SymfonyRemoteCftc\DependencyInjection\WexampleSymfonyRemoteCftcExtension;
use Wexample\SymfonyRemoteCftc\Enum\TraderGroup;
use Wexample\SymfonyRemoteCftc\Service\CftcClient;

class CftcClientTest extends TestCase
{
    use RemoteTestCaseTrait;

    /** @var list<array<string, string>> */
    private array $queries = [];

    /**
     * @param array<string, string> $changed
     *
     * @return array<string, string>
     */
    private static function row(array $changed = []): array
    {
        return $changed + [
            ':created_at' => '2026-12-30T20:30:05.123Z',
            'cftc_contract_market_code' => '088691',
            'contract_market_name' => 'GOLD',
            'report_date_as_yyyy_mm_dd' => '2026-12-28T00:00:00.000',
            'open_interest_all' => '370175',
            'noncomm_positions_long_all' => '211767',
            'noncomm_positions_short_all' => '45708',
            'comm_positions_long_all' => '56770',
            'comm_positions_short_all' => '246755',
            'nonrept_positions_long_all' => '43066',
            'nonrept_positions_short_all' => '19140',
        ];
    }

    /**
     * @param list<array<string, string>> ...$pages
     */
    private function client(array ...$pages): CftcClient
    {
        return self::build(new MockHttpClient(function (string $method, string $url) use (&$pages): MockResponse {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $this->queries[]);

            return new JsonMockResponse(array_shift($pages) ?? []);
        }));
    }

    private static function build(HttpClientInterface $httpClient): CftcClient
    {
        return new CftcClient($httpClient, 'test/1.0', options: new ClientOptions(retries: 1, retryDelay: 0));
    }

    public function testItFollowsTheNormOfTheRemotes(): void
    {
        $this->assertRemoteIsNamed(self::build(new MockHttpClient([])));
        $this->assertRemoteChecksOnce(self::build(...));
        $this->assertSame('Last report: of 2026-12-28.', $this->client([['day' => '2026-12-28T00:00:00.000']])->checkStatus()->message);
    }

    public function testAReportSaysWhoHoldsWhatAndWhenItCameOut(): void
    {
        [$report] = $this->client([self::row()])->getReports(['088691', '13874A'], new DateTimeImmutable('2026-12-23 20:30'));

        $this->assertSame('GOLD', $report->market);
        $this->assertSame('2026-12-28', $report->day->format('Y-m-d'));
        $this->assertSame('2026-12-30 20:30:05', $report->releasedAt->format('Y-m-d H:i:s'));
        $this->assertSame(166059, $report->getNet(TraderGroup::Speculators));
        $this->assertSame(-189985, $report->getNet(TraderGroup::Hedgers));
        $this->assertSame(23926, $report->getNet(TraderGroup::Small));
        $this->assertEqualsWithDelta(0.4486, $report->getNetShare(TraderGroup::Speculators), 0.0001);
        $this->assertSame("cftc_contract_market_code in ('088691', '13874A') and report_date_as_yyyy_mm_dd > '2026-12-23'", $this->queries[0]['$where']);
    }

    public function testAReportLoadedWithTheArchiveIsDatedByItsTurn(): void
    {
        $reports = $this->client([
            self::row(['report_date_as_yyyy_mm_dd' => '2022-09-06T00:00:00.000', ':created_at' => '2022-09-13T14:25:00.000Z']),
            self::row(['report_date_as_yyyy_mm_dd' => '2022-09-13T00:00:00.000', ':created_at' => '2022-09-16T19:30:05.000Z']),
            // Held back 47 days by the closing of 2025, then an archive that would have been made again years later.
            self::row(['report_date_as_yyyy_mm_dd' => '2025-09-30T00:00:00.000', ':created_at' => '2025-11-19T20:30:00.000Z']),
            self::row(['report_date_as_yyyy_mm_dd' => '2026-02-03T00:00:00.000', ':created_at' => '2028-05-02T09:00:00.000Z']),
        ])->getReports(['088691']);

        $this->assertSame(
            ['2022-09-09 19:30', '2022-09-16 19:30', '2025-11-19 20:30', '2026-02-06 20:30'],
            array_map(static fn ($report): string => $report->releasedAt->format('Y-m-d H:i'), $reports)
        );
    }

    public function testEveryPageIsRead(): void
    {
        $this->assertCount(5001, $this->client(array_fill(0, 5000, self::row()), [self::row()])->getReports(['088691']));
        $this->assertSame(['0', '5000'], array_column($this->queries, '$offset'));
    }

    public function testNothingIsAskedForNoContractNorForACodeThatIsNone(): void
    {
        $this->assertSame([], $this->client()->getReports([]));

        try {
            $this->client()->getReports(["0' or 1=1"]);
            $this->fail('A code goes into the question as it is.');
        } catch (InvalidArgumentException) {
            $this->assertSame([], $this->queries);
        }
    }

    public function testAFieldMissingIsAChangedFormat(): void
    {
        $row = self::row();
        unset($row['noncomm_positions_long_all']);

        $this->expectException(RemoteException::class);
        $this->expectExceptionMessage('noncomm_positions_long_all');
        $this->client([$row])->getReports(['088691']);
    }

    public function testTheExtensionBuildsItFromTheBundlesConfiguration(): void
    {
        $client = $this->buildRemoteService(new WexampleSymfonyRemoteCftcExtension(), CftcClient::class, ['user_agent' => 'app/2.0', 'options' => ['retries' => 4]]);

        $this->assertEquals(new ClientOptions(timeout: 60, retries: 4, retryDelay: 5), new ReflectionProperty($client, 'options')->getValue($client));
        $this->assertSame(['User-Agent' => 'app/2.0'], new ReflectionProperty($client, 'headers')->getValue($client));
    }
}
