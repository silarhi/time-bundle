# CLAUDE.md

Time Bundle gives a Symfony app four kinds of dates (system UTC, app zone, user zone, calendar) and the code that keeps
them apart: services, Twig filters, form types, opt-in UTC storage and a migration helper. Born in CerfaHub
(`~/Sites/silarhi/cerfahub.fr`, spec `docs/superpowers/specs/2026-12-11-time-zones-design.md`), sized for the Locades
apps, Airbus MMS and Docland, by-night.fr and offre-parrainages.fr.

## Tech Stack

- PHP 8.4+, Symfony 7.4 / 8.x, `ext-intl`; runtime: `symfony/clock`, `config`, `dependency-injection`, `http-kernel`
- Optional, wired when installed: Twig, Form, Serializer (`serializer` bundle on 8.2+, `framework.serializer` on 7.4),
  DoctrineBundle and DBAL 4.3+

## Repository Structure

```
src/
├── Zone/            # TimeZones (the only place that names a zone), UserTimeZoneProviderInterface
├── Calendar/        # AppCalendar: today(), dayOf(), startOfDay(), endOfDay()
├── Format/          # DateFormatter: app*, user*, calendarDate(), isoDateTime(); format names or ICU patterns
├── Twig/            # TimeExtension
├── Form/            # Extension/DateTimeTypeExtension (user zone), Type/AppDayType
├── Doctrine/        # Migration/TimeZoneShift (PostgreSQL, MySQL, MariaDB)
├── Exception/
└── TimeBundle.php   # configuration, services, the opt-in prepends (doctrine, serializer), PHP's zone at boot
tests/               # mirrors src/, Functional/ boots Fixtures/TestKernel (framework, twig, doctrine)
```

## Rules

- Nothing that changes stored data is on by default: `system_timezone`, `doctrine_utc_types` and `serializer_utc` go
  together with a migration, in one release.
- A calendar value is midnight in PHP's zone, as `date_immutable` reads it, and is never converted.
- `model_timezone` is never set: PHP's zone is the zone the storage reads in, before and after the move to UTC.

## Build & Test Commands

```bash
composer install
vendor/bin/phpunit --no-coverage
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix
vendor/bin/rector process
```

## Changelog

`CHANGELOG.md`: entries go under the next version (`## [0.2.0] - Unreleased`), never under `[Unreleased]`.
