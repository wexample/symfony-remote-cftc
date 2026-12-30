<?php

namespace Wexample\SymfonyRemoteCftc\Service;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Class\AbstractHttpRemote;
use Wexample\SymfonyRemoteCftc\Class\CommitmentsReport;
use Wexample\SymfonyRemoteCftc\Enum\TraderGroup;
use Wexample\SymfonyRemoteCftc\Helper\ReleaseHelper;

/**
 * The Commitments of Traders, from the CFTC's public archive: who holds each
 * American future at the end of a day — the speculators, the hedgers, the
 * small —, since 1986. The `legacy` report, futures alone: the one with the
 * longest history. No key.
 *
 * It says when each report entered the archive, which is when it came out —
 * but for those loaded together when the archive was made, whose release is
 * worked out (ReleaseHelper).
 */
class CftcClient extends AbstractHttpRemote
{
    public const string KEY = 'cftc';

    public const string DEFAULT_URL = 'https://publicreporting.cftc.gov/resource/6dca-aqww.json';

    private const int PAGE = 5000;

    private const string ENTERED = ':created_at';

    private const string CONTRACT = 'cftc_contract_market_code';

    private const string DAY = 'report_date_as_yyyy_mm_dd';

    private const string MARKET = 'contract_market_name';

    private const string OPEN_INTEREST = 'open_interest_all';

    /** What each group holds bought and sold. */
    private const array HELD = [
        TraderGroup::Speculators->value => ['noncomm_positions_long_all', 'noncomm_positions_short_all'],
        TraderGroup::Hedgers->value => ['comm_positions_long_all', 'comm_positions_short_all'],
        TraderGroup::Small->value => ['nonrept_positions_long_all', 'nonrept_positions_short_all'],
    ];

    /** The archive was made that day: what describes an earlier one was loaded with it. */
    private const string ARCHIVE_MADE = '2022-09-13';

    /** Longer than any report was ever held back, 47 days: entered later than that after its turn, it was loaded again. */
    private const string LATEST = '+75 days';

    public function __construct(
        HttpClientInterface $httpClient,
        string $userAgent,
        private readonly string $url = self::DEFAULT_URL,
        ClientOptions $options = new ClientOptions(timeout: 60, retries: 3, retryDelay: 5),
    ) {
        parent::__construct($httpClient, $options, ['User-Agent' => $userAgent]);
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'Commitments of Traders (CFTC)';
    }

    protected function probe(): RemoteStatus
    {
        $last = $this->requestJson('GET', $this->url, ['query' => ['$select' => 'max('.self::DAY.') as day']])[0]['day'] ?? null;

        return null === $last ? RemoteStatus::down('It holds no report.') : RemoteStatus::up(sprintf('Last report: of %s.', substr($last, 0, 10)));
    }

    /**
     * @param list<string>           $contracts the CFTC's codes: `088691`, gold
     * @param DateTimeInterface|null $since     those describing a later day alone; every one when null
     *
     * @return list<CommitmentsReport> by day, oldest first
     *
     * @throws RemoteException
     */
    public function getReports(
        array $contracts,
        ?DateTimeInterface $since = null
    ): array {
        foreach ($contracts as $contract) {
            if (1 !== preg_match('/^[0-9A-Z+]{6}$/', $contract)) {
                throw new InvalidArgumentException(sprintf('"%s" is no contract code of the CFTC.', $contract));
            }
        }

        if ([] === $contracts) {
            return [];
        }

        $where = self::CONTRACT.' in ('.implode(', ', array_map(static fn (string $contract): string => "'".$contract."'", $contracts)).')'
            .(null === $since ? '' : sprintf(" and %s > '%s'", self::DAY, $since->format('Y-m-d')));
        $reports = [];

        do {
            $rows = $this->requestJson('GET', $this->url, ['query' => [
                '$select' => implode(',', [self::ENTERED, self::CONTRACT, self::MARKET, self::DAY, self::OPEN_INTEREST, ...array_merge(...array_values(self::HELD))]),
                '$where' => $where,
                '$order' => self::DAY.', '.self::CONTRACT,
                '$limit' => self::PAGE,
                '$offset' => count($reports),
            ]]);

            foreach ($rows as $row) {
                $reports[] = $this->read($row);
            }
        } while (self::PAGE === count($rows));

        return $reports;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function read(array $row): CommitmentsReport
    {
        foreach ([self::ENTERED, self::CONTRACT, self::DAY, self::OPEN_INTEREST, ...array_merge(...array_values(self::HELD))] as $field) {
            if (! isset($row[$field])) {
                throw new RemoteException(self::KEY, sprintf('A report of %s says nothing of "%s": its format changed.', $row[self::CONTRACT] ?? 'the CFTC', $field));
            }
        }

        $day = new DateTimeImmutable(substr($row[self::DAY], 0, 10), new DateTimeZone('UTC'));

        return new CommitmentsReport(
            $row[self::CONTRACT],
            $row[self::MARKET] ?? $row[self::CONTRACT],
            $day,
            self::releaseOf($day, new DateTimeImmutable($row[self::ENTERED])),
            (int) $row[self::OPEN_INTEREST],
            array_map(static fn (array $fields): array => ['long' => (int) $row[$fields[0]], 'short' => (int) $row[$fields[1]]], self::HELD),
        );
    }

    private static function releaseOf(
        DateTimeImmutable $day,
        DateTimeImmutable $entered
    ): DateTimeImmutable {
        $due = ReleaseHelper::releaseOf($day);
        $loaded = $day->format('Y-m-d') < self::ARCHIVE_MADE || $entered > $due->modify(self::LATEST);

        return $loaded ? $due : $entered->setTimezone(new DateTimeZone('UTC'));
    }
}
