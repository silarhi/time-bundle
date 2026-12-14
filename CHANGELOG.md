# Changelog

## [0.2.0] - Unreleased

### Added

- twig-cs-fixer (3.6+): `TimeStandard`, or its rules one by one, refuses in the templates the date filters of Twig and
  twig/intl-extra, which format in Twig's zone (`PhpZoneFilterRule`), and a date read from the system clock, `date()`
  or a date string relative to now given to a date filter (`ClocklessDateRule`)

## [0.1.1] - 2026-12-14

### Fixed

- The bundle boots without symfony/clock: `AppCalendar` reads the `clock` service of the app when it has one, else
  the system clock (`NativeClock`); so does the `app_timezone` of `TimeZoneExtension`, which threw before
- `silarhiTime.clock` leaves a clock alone: a class that implements `ClockInterface` reads the system clock

## [0.1.0] - 2026-12-14

### Added

- `TimeZones` (system, app and user zones), `AppCalendar` and `DateFormatter`; `AppCalendar::get()`, the calendar of
  the kernel where nothing is injected (an entity, an enum), as `Clock::get()`
- The zone of each user: `UserTimeZoneAwareInterface` on the user entity, read by `UserTimeZoneResolver` from the
  security token; `UserTimeZoneResolverInterface` (`resolve()`, `resolveForUser()`) for a resolver of your own; the
  reader of the request (`TimeZones::user()`, `DateFormatter::user*()`) or a given user, such as an email's recipient
  (`forUser()`, `user*For()`, `user:` of the `user_*` filters)
- A zone PHP does not know fails loudly: `InvalidTimeZoneException`, from the app zone, a user's zone or a migration;
  a `user_timezone_resolver` that does not exist or is not a resolver stops the container from building
- EasyAdmin: `TimeZoneFieldConfigurator` sets the zone of every date field from the Doctrine type of its property
- PHPUnit: `TimeZoneExtension` (PHP's zone for a run, and with `app_timezone` the `AppCalendar::get()` of each test) and
  `#[WithTimeZone]` (for a test), `UserTimeZoneSensitiveTrait`
  (`mockUserTimeZone()` in kernel tests), `DateAssertionsTrait` (`assertSameInstant()`, `assertCalendarDate()`),
  `TimeServicesTrait` (the services built by hand, from a clock of the test)
- PHPStan: `extension.neon`, registered by phpstan/extension-installer, its rules off until `silarhiTime.allRules` (or
  `clock`, `midnight`, `zoneName`, `intlZone`): they refuse a date read from the system clock, a relative date held in a
  constant included (`silarhiTime.clock`), midnight of now in PHP's zone (`silarhiTime.midnight`), a zone named in the
  code (`silarhiTime.zoneName`) and an `IntlDateFormatter` without a zone (`silarhiTime.intlZone`)
- Twig: `app_format_*`, `user_format_*`, `calendar_format_date`, `iso_date`, `iso_datetime` and `app_today()`;
  `DateFormatter::isoDate()`, a calendar value for a machine (`2026-12-11`), never converted
- Forms: the user zone of every `DateTimeType`, `AppDayType`
- Opt-in UTC storage: `system_timezone`, `doctrine_utc_types` and `serializer_utc`
- `TimeZoneShift`: the SQL of the migration of the stored dates, PostgreSQL, MySQL and MariaDB

[0.2.0]: https://github.com/silarhi/time-bundle/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/silarhi/time-bundle/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/silarhi/time-bundle/releases/tag/v0.1.0
