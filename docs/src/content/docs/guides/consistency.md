---
title: Keeping it consistent
description: CI checks that refuse a zone written outside one place, a Twig date filter and a date made without the clock.
sidebar:
    order: 6
---

Once an app has moved its dates, three `git grep` keep it there. Run them in CI next to the tests:

```bash
# A zone named outside the configuration and the kernel
git grep -nE "Europe/Paris|'UTC'|new DateTimeZone\(|date_default_timezone_set\(" -- src templates ':!src/Kernel.php'

# A Twig date filter instead of a filter of its kind
git grep -nE '\|(date|format_date|format_datetime|format_time)\b' -- templates

# A date made without the clock
git grep -nE -e 'new \\?DateTime(Immutable)?\(\)|(^|[^a-zA-Z0-9_>:$\\])\\?date\(' --and --not -e 'function date\(' -- src
```

Each prints what it finds and exits 0 when it finds something: fail the job then.

```yaml
# .github/workflows/ci.yml
- name: Dates
  run: |
      failed=0
      if git grep -nE '\|(date|format_date|format_datetime|format_time)\b' -- templates; then failed=1; fi
      # ...
      exit $failed
```

The test suite can run in the old zone too: `php -d date.timezone=Europe/Paris vendor/bin/phpunit` passes once
`system_timezone` is on, which is what it promises.
