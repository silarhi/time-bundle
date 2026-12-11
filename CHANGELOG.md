# Changelog

## [0.1.0] - Unreleased

### Added

- `TimeZones` (system, app and user zones), `UserTimeZoneProviderInterface`, `AppCalendar` and `DateFormatter`
- Twig: `app_format_*`, `user_format_*`, `calendar_format_date`, `iso_datetime` and `app_today()`
- Forms: the user zone of every `DateTimeType`, `AppDayType`
- Opt-in UTC storage: `system_timezone`, `doctrine_utc_types` and `serializer_utc`
- `TimeZoneShift`: the SQL of the migration of the stored dates, PostgreSQL, MySQL and MariaDB

[0.1.0]: https://github.com/silarhi/time-bundle/releases/tag/v0.1.0
