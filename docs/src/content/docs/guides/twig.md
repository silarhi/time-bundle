---
title: Twig
description: Format the dates of a template by kind with the Time Bundle filters, without a zone or a pattern.
sidebar:
    order: 1
---

## The filters

```twig
{{ invoice.dueAt|app_format_date }}              {# 15/01/2027: a day a rule set #}
{{ invoice.dueAt|app_format_datetime }}          {# 15/01/2027 23:59 #}
{{ document.createdAt|user_format_datetime }}    {# when it happened #}
{{ limit.retryAfter|user_format_time }}          {# 10:45 #}
{{ person.birthDate|calendar_format_date }}      {# a day without time #}
{{ offer.endDate|iso_date }}                     {# 2026-12-11: a day, for a machine #}
{{ news.publishedAt|iso_datetime }}              {# 2026-12-11T09:30:00Z #}
```

`app_format_*` and `user_format_*` each have `_date`, `_datetime` and `_time`. The [reference](/reference/twig/)
lists them all.

## Formats

A filter takes a format name or an ICU pattern:

```twig
{{ news.publishedAt|user_format_date('long') }}           {# 1er novembre 2026, November 1, 2026 in English #}
{{ call.createdAt|user_format_datetime('seconds') }}      {# a name of your configuration #}
{{ change.at|user_format_datetime('dd/MM/y à HH:mm') }}   {# an ICU pattern #}
```

The names are `date`, `date_time`, `time` and `long`, plus those of
[`formats`](/reference/configuration/#formats). The four defaults follow the locale of the request, and so does a name
of `formats` given as a skeleton or as patterns by locale; a pattern given to the filter is written as it is. In French, `long` writes the first day of a month as an ordinal,
"1er", which ICU has no pattern for. Give a pattern a name once it repeats.

## Machine dates

`iso_datetime` writes RFC 3339 in UTC, for a `<time datetime>`, JSON-LD or a feed:

```twig
<time datetime="{{ article.publishedAt|iso_datetime }}">{{ article.publishedAt|user_format_date('long') }}</time>
```

A calendar value in a `datetime` attribute is a day, not an instant: `iso_date` writes it as it is, never converted.

```twig
<time datetime="{{ offer.endDate|iso_date }}">{{ offer.endDate|calendar_format_date('long') }}</time>
```

ISO days sort as strings, so two days compare in a template without their time getting in the way:

```twig
{% if session.endDate|iso_date < app_today()|iso_date %}Terminé{% endif %}
{% if session.startDate|iso_date == session.endDate|iso_date %}Le {{ session.startDate|calendar_format_date }}{% endif %}
```

An instant's day is the day of a zone: `app_format_date('y-MM-dd')`.

## What a filter takes

- a `DateTimeInterface`;
- a string PHP reads: a day (`2026-12-11`), an ATOM date kept in a JSON column;
- an int, a Unix timestamp read in UTC: the way Symfony's YAML parser gives `checked_at: 2026-11-15`;
- `null`, which gives an empty string (Twig's `|date` would give now).

## Today

`app_today()` is the calendar value of the current day of the app:

```twig
© {{ app_today()|calendar_format_date('y') }}
{% if offer.endDate >= app_today() %}Valable jusqu'au {{ offer.endDate|calendar_format_date('long') }}{% endif %}
```
