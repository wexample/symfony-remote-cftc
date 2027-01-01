# symfony-remote-cftc

Version: 2.0.0

The Commitments of Traders of the CFTC as a symfony-remote: what the speculators, the hedgers and the small hold on each American future, each report dated by the moment it came out

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php
Wexample\SymfonyRemote\WexampleSymfonyRemoteBundle::class => ['all' => true],
Wexample\SymfonyRemoteCftc\WexampleSymfonyRemoteCftcBundle::class => ['all' => true],
```

No key, and nothing to configure:

```yaml
# config/packages/wexample_symfony_remote_cftc.yaml — every value optional
wexample_symfony_remote_cftc:
  user_agent: 'my-app/1.0'
  options: { timeout: 60, retries: 3, retry_delay: 5 }    # php-api ClientOptions, in seconds
```

`symfony-remote-cftc` reads the Commitments of Traders, the report where the CFTC — the American regulator of futures — tells who holds each future at the end of a day: those trading it for its price alone (the *speculators*), those whose business it is (the *hedgers*), and those too small to be named one by one. Gold, oil, the S&P 500, the euro, Bitcoin: some four hundred futures, the oldest since 1986.

The report describes a day and comes out a few days later. `CftcClient` gives both, and it is the second that says when a figure was known: a study that reads it on the first looks ahead.

`CftcClient` is a `symfony-remote`: `remote:status` says of which day the last report is.
