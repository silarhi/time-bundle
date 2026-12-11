---
title: Kinds of dates
description: The four kinds of dates of the Time Bundle, system, app, user and calendar, and how to tell which one a date is.
sidebar:
    order: 2
---

Every date of an app is one of four kinds. The kind says which zone the date is read in, so a template, a form or a
manager never names a zone.

| Kind     | Zone                                                     | For                                                              |
| -------- | -------------------------------------------------------- | ---------------------------------------------------------------- |
| System   | UTC                                                      | storage, logs, what a machine reads: an API, a webhook, a header |
| App      | `app_timezone`                                           | the rules of the app: a day, a period, a deadline, a cron        |
| User     | the app zone, or [the person's](/guides/user-time-zone/) | what a person reads: when something happened                     |
| Calendar | none                                                     | a day without time: a birth date, a validity, a `date` column    |

## Instants and calendar values

An **instant** is a point in time: a `DateTimeImmutable` whose zone does not matter, only the moment it names.
`createdAt`, `expiresAt` and `publishedAt` are instants. They are shown in the app zone or the user zone.

A **calendar value** is a day without time: midnight in PHP's zone, as Doctrine's `date_immutable` reads it. A birth
date, the first day of an offer, the day a list was announced. It is never converted: `02/05/1990` stays
`02/05/1990` in every zone.

## App or user

Both read an instant. Pick by who decided the date:

- **app**: a rule of the app set it, and it means a day of the app. A trial ends on the 15th, a version is retired on
  the 1st, an invoice is due on the 30th.
- **user**: something happened then. A document was created, a key was last used, a webhook was sent.

Until the app knows the zone of the person reading, both give the same result. They part the day a
[user time zone resolver](/guides/user-time-zone/) does.

## The day of the app

A rule that counts days ("valid until", "expires tomorrow", "the generations of the day") counts the days of the app
zone. `AppCalendar::today()` gives the calendar value of the current day of the app: unlike `new
DateTimeImmutable('today')`, it is right between midnight and 2 am when PHP runs in UTC.

```php
$offer->getEndDate() >= $this->calendar->today(); // a calendar value against a calendar value
$this->calendar->dayOf($order->getCreatedAt());   // the day of the app an instant falls on
$this->calendar->startOfDay($day);                // the instant that day of the app starts at
```

Compare an instant with an instant and a calendar value with a calendar value, never one with the other.
