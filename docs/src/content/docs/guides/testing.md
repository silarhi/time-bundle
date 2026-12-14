---
title: Testing
description: Run the tests of a Symfony app in another time zone, pin the zone of a test, mock the zone of the users and assert instants and calendar dates.
sidebar:
    order: 7
---

## Run the suite in a zone far from UTC

Code that leans on the `php.ini` of the machine passes on a CI in UTC and breaks in production. Run the suite in a zone
14 hours away, where such code fails at once:

```xml
<!-- phpunit.xml.dist -->
<extensions>
    <bootstrap class="Silarhi\TimeBundle\PHPUnit\TimeZoneExtension">
        <parameter name="timezone" value="Pacific/Kiritimati"/>
    </bootstrap>
</extensions>
```

Without the `timezone` parameter, the extension keeps the `php.ini` zone and only applies `#[WithTimeZone]`. With
[`system_timezone`](/guides/utc-storage/), a kernel that boots sets PHP's zone to UTC whatever the run says: the
parameter then tests the code that runs before the kernel, and the commands and workers of other apps.

## The calendar of a test without a kernel

`AppCalendar::get()`, the calendar of the code that gets no service (an entity, an enum), is set when a kernel boots.
A unit test that reaches such code without one gets it from the extension, given the app zone:

```xml
<bootstrap class="Silarhi\TimeBundle\PHPUnit\TimeZoneExtension">
    <parameter name="timezone" value="Pacific/Kiritimati"/>
    <parameter name="app_timezone" value="Europe/Paris"/>
</bootstrap>
```

Each test then has a calendar from its `setUp()` on, on Symfony's global clock, so `ClockSensitiveTrait::mockTime()`
moves its days too (without symfony/clock, on the system clock). A kernel booted in the test replaces it, and gives it back when it
shuts down.

## Pin the zone of a test

`#[WithTimeZone]` sets PHP's zone while a test runs, and restores it after. On the class, it applies to each of its
tests; on a method, it wins over the class.

```php
use Silarhi\TimeBundle\PHPUnit\WithTimeZone;

#[WithTimeZone('Europe/Paris')]
final class InvoiceDueDateTest extends TestCase
{
    public function testTheDueDateInParis(): void
    {
        // ...
    }

    #[WithTimeZone('America/New_York')]
    public function testTheSameDueDateInNewYork(): void
    {
        // ...
    }
}
```

It needs the `TimeZoneExtension` in `phpunit.xml`. Data providers run before it, in the zone of the run. A zone PHP
does not know fails the test.

## Mock the zone of the users

In a `KernelTestCase` or a `WebTestCase`, `mockUserTimeZone()` makes every user read in a zone until the end of the
test, as `ClockSensitiveTrait` does for the clock:

```php
use Silarhi\TimeBundle\PHPUnit\UserTimeZoneSensitiveTrait;

final class InvoiceControllerTest extends WebTestCase
{
    use UserTimeZoneSensitiveTrait;

    public function testTheDatesOfAnInvoiceInTokyo(): void
    {
        $client = self::createClient();
        self::mockUserTimeZone('Asia/Tokyo');

        $client->request('GET', '/invoices/1');

        self::assertSelectorTextContains('.paid-at', '12/12/2026 18:30');
    }
}
```

`null` mocks a user without a zone of their own: the app zone. In the test environment (`framework.test: true`), the
bundle wraps your resolver in a `MockUserTimeZoneResolver`, which answers for every user once mocked; a kernel booted
again starts without it.

## Build the services by hand

A unit test that builds a service itself, with a `MockClock`, takes the services of the bundle from
`TimeServicesTrait` instead of wiring `TimeZones` and a resolver:

```php
use Silarhi\TimeBundle\PHPUnit\TimeServicesTrait;
use Symfony\Component\Clock\MockClock;

final class OfferPublisherTest extends TestCase
{
    use TimeServicesTrait;

    public function testAnOfferEndsAtTheEndOfItsDay(): void
    {
        $publisher = new OfferPublisher(self::createAppCalendar('Europe/Paris', new MockClock('2026-12-11 23:30 UTC')));
        // ...
    }
}
```

`createTimeZones()`, `createAppCalendar()` and `createDateFormatter()` take the app zone, as the configuration does;
`createDateFormatter()` also its locale, the formats of the configuration and the zone every user reads in. In a
`KernelTestCase`, take them from the container instead: they follow the configuration.

## Assert dates

```php
use Silarhi\TimeBundle\PHPUnit\DateAssertionsTrait;

final class TrialTest extends TestCase
{
    use DateAssertionsTrait;

    public function testTheTrialEnds(): void
    {
        // The same moment, whatever the zones: compared, and shown on failure, in UTC
        self::assertSameInstant('2027-01-15 00:00 Europe/Paris', $account->getTrialEndsAt());

        // A day without time: midnight of that day in its own zone, never converted
        self::assertCalendarDate('2027-01-15', $offer->getEndDate());
    }
}
```
