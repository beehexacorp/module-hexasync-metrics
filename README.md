# HexaSync Metrics — Magento 2 health dashboard

[![Latest Stable Version](https://img.shields.io/packagist/v/beehexacorp/module-hexasync-metrics.svg)](https://packagist.org/packages/beehexacorp/module-hexasync-metrics)
[![Total Downloads](https://img.shields.io/packagist/dt/beehexacorp/module-hexasync-metrics.svg)](https://packagist.org/packages/beehexacorp/module-hexasync-metrics)
[![PHP Version](https://img.shields.io/packagist/php-v/beehexacorp/module-hexasync-metrics.svg)](https://packagist.org/packages/beehexacorp/module-hexasync-metrics)
[![License](https://img.shields.io/packagist/l/beehexacorp/module-hexasync-metrics.svg)](https://github.com/beehexacorp/module-hexasync-metrics/blob/master/LICENSE)

Admin dashboard and report pages that surface **Magento 2 + HexaSync** system health at a glance — order, product and
sync metrics with color thresholds, trend badges, sparklines and daily snapshots. Catch sync failures and data issues
before they hurt the store.

> _(Add a dashboard screenshot here — `docs/dashboard.png` — strongly recommended for Packagist/GitHub trust.)_

- **Website:** https://www.beehexa.com/
- **Docs:** https://www.beehexa.com/resources/open-source/magento-hexasync/

## Requirements

| | Supported |
|---|---|
| Magento | 2.4 (`magento/framework >= 102`) |
| PHP | 8.1 – 8.3 |
| Pairs with | [`beehexacorp/module-hexasync`](https://packagist.org/packages/beehexacorp/module-hexasync) (reads `beehexa_hexasync_log`) |

## Highlights

- **Threshold color states** per card: ok (green), warning (orange), critical (red).
- **Trend badges** (7d / 30d) with direction indicators and **sparklines**.
- **Daily snapshot persistence** (`beehexa_hexasync_metric_snapshot`) with 400-day retention.
- **Drill-down links** from cards to report sections.

## Metrics

- **Orders** — not completed, not synced, completed older than 3 months.
- **Products** — negative qty, duplicate SKU, negative price, oversold risk.
- **Sync** (`beehexa_hexasync_log`) — errors (24h), pending/failed tasks, retries > 3, success rate, stale pending (2h/24h),
  log volume, status breakdown, top error messages / failed profiles / action types / task names, retry distribution.

## Admin pages

`HexaSync Metrics > Dashboard | Order Reports | Product Reports | Sync Reports`

Thresholds: `Stores > Configuration > General > HexaSync Metrics > Dashboard Thresholds` (Default / Website scope).

## Installation

```bash
composer require beehexacorp/module-hexasync-metrics
php bin/magento module:enable Beehexa_HexaSyncMetrics
php bin/magento setup:upgrade
php bin/magento cache:flush
```

## Snapshots

```bash
# Manual capture
php bin/magento beehexa:metrics:snapshot:capture
php bin/magento beehexa:metrics:snapshot:capture --date=2026-04-20
```

Daily cron runs at `05:00` (`etc/crontab.xml`).

## More from Beehexa

| Module | Purpose |
|---|---|
| [beehexacorp/module-hexasync](https://github.com/beehexacorp/magento-hexasync) | Connect Magento 2 to the HexaSync platform |
| [beehexacorp/magento-base](https://github.com/beehexacorp/magento-base) | Shared foundation |
| [beehexacorp/module-webhook](https://github.com/beehexacorp/magento2-webhook) | Push Magento events to any webhook endpoint |

Part of [Beehexa's open-source work](https://www.beehexa.com/resources/open-source/magento-hexasync/).

## License

[MIT](LICENSE)
