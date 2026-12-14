---
title: In PHP
description: Read the zones, the days of the app and format dates in PHP with TimeZones, AppCalendar and DateFormatter.
sidebar:
    order: 2
---

Three services, autowired by their class.

## TimeZones

The only place that names a zone.

```php
use Silarhi\TimeBundle\Zone\TimeZones;

$this->timeZones->system();  // the system_timezone, UTC by default
$this->timeZones->app();     // the app_timezone
$this->timeZones->user();              // the zone of the reader of the request, else the app zone
$this->timeZones->forUser($recipient); // the zone of a given user, else the app zone
```

The system zone is the `system_timezone` of the configuration, UTC unless an app stores and logs in another zone.

## AppCalendar

Between instants and the days of the app. It reads "now" from the clock (`ClockInterface`): the `clock` service of the
app, so a test freezes it with Symfony's `MockClock` or `ClockSensitiveTrait`, else, without symfony/clock, the system
clock.

```php
use Silarhi\TimeBundle\Calendar\AppCalendar;

$this->calendar->today();             // the calendar value of the current day of the app
$this->calendar->dayOf($instant);     // the day of the app $instant falls on
$this->calendar->startOfDay($day);    // the instant that day of the app starts at
$this->calendar->endOfDay($day);      // the instant the next one starts at, excluded
```

A day of the app lasts 23 or 25 hours when the clocks change: `startOfDay()` and `endOfDay()` take care of it.

```php
// The calls of a day of the app
$qb->andWhere('c.createdAt >= :from AND c.createdAt < :to')
    ->setParameter('from', $this->calendar->startOfDay($day))
    ->setParameter('to', $this->calendar->endOfDay($day));
```

## DateFormatter

Everything a person reads outside a template: an email subject, a flash message, an exception message, a file name.

```php
use Silarhi\TimeBundle\Format\DateFormatter;

$this->addFlash('success', sprintf('Votre essai continue jusqu\'au %s.', $this->dateFormatter->appDate($trialEndsAt, DateFormatter::LONG)));
$filename = sprintf('export_%s.csv', $this->dateFormatter->userDateTime($this->clock->now(), 'y-MM-dd_HHmmss'));
```

| Method                                | Zone                     | Default format |
| ------------------------------------- | ------------------------ | -------------- |
| `appDate()`                           | app                      | `date`         |
| `appDateTime()`                       | app                      | `date_time`    |
| `appTime()`                           | app                      | `time`         |
| `userDate()`, `userDateFor()`         | the reader, a given user | `date`         |
| `userDateTime()`, `userDateTimeFor()` | the reader, a given user | `date_time`    |
| `userTime()`, `userTimeFor()`         | the reader, a given user | `time`         |
| `calendarDate()`                      | the date's own: none     | `date`         |
| `isoDate()`                           | the date's own: none     | `Y-m-d`        |
| `isoDateTime()`                       | UTC, RFC 3339            |                |

## Now

"Now" comes from the clock: `ClockInterface` in a service, `Clock::get()->now()` where nothing is injected (an entity
constructor). `new DateTimeImmutable()` and `date()` read the system clock a test cannot freeze, and
`new DateTimeImmutable('today')` is midnight in PHP's zone, not in the app zone: use `AppCalendar::today()`.

## Where nothing is injected

An entity, an enum or a static helper gets no service. `AppCalendar::get()` is the calendar of the kernel, set when it
boots, as `Clock::get()` is the clock:

```php
use Silarhi\TimeBundle\Calendar\AppCalendar;

public function isOver(): bool
{
    return $this->endDate < AppCalendar::get()->today();
}
```

It reads the same clock as the service, so `ClockSensitiveTrait` freezes it. Without a kernel, it throws a
`LogicException`: a unit test gets one from [the PHPUnit extension](/guides/testing/#the-calendar-of-a-test-without-a-kernel),
or sets one with `AppCalendar::set()`, which returns the calendar it replaces. Prefer the service wherever one can be injected.
