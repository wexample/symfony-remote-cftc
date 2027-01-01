## The reports

```php
$reports = $cftc->getReports(['088691', '13874A'], since: new DateTimeImmutable('2026-12-23'));

foreach ($reports as $report) {
    $report->contract;                                    // "088691", the CFTC's code
    $report->market;                                      // "GOLD"
    $report->day;                                         // 2026-12-28: the day described
    $report->releasedAt;                                  // 2026-12-30 20:30:08 UTC: when it came out
    $report->openInterest;                                // 370175 contracts
    $report->getNet(TraderGroup::Speculators);            // 166059: bought less sold
    $report->getNetShare(TraderGroup::Speculators);       // 0.449, of all that is open: what compares over the years
}
```

By day, oldest first; without `since`, all there is. `TraderGroup` has the three of the report — `Speculators`, `Hedgers`, `Small` —; their nets add up to nothing.

It is the *legacy* report, on futures alone: the one with the longest history. A few codes:

| | | | |
|---|---|---|---|
| Gold | `088691` | S&P 500 (E-mini) | `13874A` |
| Silver | `084691` | Nasdaq 100 (E-mini) | `209742` |
| Platinum | `076651` | Euro | `099741` |
| Palladium | `075651` | Yen | `097741` |
| Copper | `085692` | Pound | `096742` |
| Oil, WTI | `067651` | Bitcoin | `133741` |
| Oil, Brent | `06765T` | Ether | `146021` |
| Natural gas | `023651` | Solana | `177741` |

A code is not a market's for ever: a contract closes, another opens beside it.

## When a report comes out

At 15:30 in New York. Each Friday for the Tuesday before, until mid-December 2026; since then twice a week, on Wednesday for Monday and on Friday for Wednesday. A holiday puts it off to the next working day.

`releasedAt` is the moment the report entered the CFTC's archive, to the second. The archive was made on 13 September 2022: for the reports loaded with it, `ReleaseHelper` works the release out by the CFTC's own rule — the third working day —, the weeks its offices were closed included. Compared on the four years where both are known, the two agree on every report but those the CFTC announced late. Where the rule is loose — two reports together every two weeks until 2000, once a month before 1992 —, the latest moment it allows is taken: a report may be dated late, never early.
