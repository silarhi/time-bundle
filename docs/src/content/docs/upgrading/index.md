---
title: Upgrading
description: What changes, and what to do, when you upgrade the Time Bundle to a new release.
sidebar:
    order: 1
---

Before 1.0, each 0.x minor release can break something: Composer treats `^0.1` as `>=0.1.0 <0.2.0`, so upgrading
from 0.1 to 0.2 means changing the constraint in your `composer.json`. Read its section below, and the
[changelog](https://github.com/silarhi/time-bundle/blob/main/CHANGELOG.md), which lists every change.

## From 0.2 to 0.3

- `system_timezone` is the system zone, `UTC` by default, no longer a switch: `system_timezone: true` becomes
  `set_php_timezone: true` (a boolean fails with a message that names it).
- `TimeZones::SYSTEM` is gone: read the zone from `TimeZones::system()`, or name `UTC` where it is UTC by contract,
  such as the dates an outside API sends.
- `doctrine_utc_types` needs `system_timezone: UTC`, its default.
- In `phpunit.xml`, the `app_timezone` parameter of `TimeZoneExtension` can go: the extension reads the configuration
  from the kernel of the app. So can a `tests/bootstrap.php` that sets PHP's zone to UTC for `set_php_timezone`, and
  the zones given to `TimeServicesTrait` that the configuration already has ([Testing](/guides/testing/)).
