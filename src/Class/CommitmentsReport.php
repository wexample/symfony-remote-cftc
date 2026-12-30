<?php

namespace Wexample\SymfonyRemoteCftc\Class;

use DateTimeImmutable;
use Wexample\SymfonyRemoteCftc\Enum\TraderGroup;

/**
 * Who held a future at the end of one day, as the CFTC told it a few days
 * later: what is known of it is known from `releasedAt` on, never from `day`.
 */
final readonly class CommitmentsReport
{
    /**
     * @param string                                          $contract   the CFTC's code: `088691`
     * @param string                                          $market     its name there: `GOLD`
     * @param DateTimeImmutable                               $day        the day described, at midnight UTC
     * @param DateTimeImmutable                               $releasedAt when it came out, UTC
     * @param int                                             $openInterest every contract open
     * @param array<string, array{long: int, short: int}> $held       by TraderGroup value
     */
    public function __construct(
        public string $contract,
        public string $market,
        public DateTimeImmutable $day,
        public DateTimeImmutable $releasedAt,
        public int $openInterest,
        private array $held,
    ) {
    }

    public function getLong(TraderGroup $group): int
    {
        return $this->held[$group->value]['long'];
    }

    public function getShort(TraderGroup $group): int
    {
        return $this->held[$group->value]['short'];
    }

    /**
     * What the group holds bought, less what it holds sold; the three groups'
     * add up to nothing, each contract bought being sold by another.
     */
    public function getNet(TraderGroup $group): int
    {
        return $this->getLong($group) - $this->getShort($group);
    }

    /**
     * getNet() as a share of every contract open, from -1 to 1: what compares
     * from one year to the next, and from one future to another. Null while
     * nothing is open.
     */
    public function getNetShare(TraderGroup $group): ?float
    {
        return 0 === $this->openInterest ? null : $this->getNet($group) / $this->openInterest;
    }
}
