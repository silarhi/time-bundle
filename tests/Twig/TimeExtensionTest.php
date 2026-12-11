<?php

declare(strict_types=1);

/*
 * This file is part of the Time Bundle package.
 *
 * (c) SILARHI <dev@silarhi.fr>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Silarhi\TimeBundle\Tests\Twig;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Format\DateFormatter;
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Silarhi\TimeBundle\Twig\TimeExtension;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Clock\MockClock;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TimeExtensionTest extends TestCase
{
    public function testTheFiltersByKind(): void
    {
        self::assertSame(
            '12/12/2026|12/12/2026 00:30|00:30|12/12/2026|12/12/2026 00:30|00:30|2026-12-11T23:30:00Z',
            $this->render('{{ d|app_format_date }}|{{ d|app_format_datetime }}|{{ d|app_format_time }}|{{ d|user_format_date }}|{{ d|user_format_datetime }}|{{ d|user_format_time }}|{{ d|iso_datetime }}', ['d' => new DateTimeImmutable('2026-12-11 23:30:00 UTC')]),
        );
    }

    public function testADayForAMachineAndTwoDaysCompared(): void
    {
        self::assertSame('2026-12-11', $this->render('{{ d|iso_date }}', ['d' => new DateTimeImmutable('2026-12-11')]));
        self::assertSame('', $this->render('{{ d|iso_date }}', ['d' => null]));
        // ISO days sort as strings: "before", "the same day" in a template
        self::assertSame('before|same', $this->render('{{ a|iso_date < b|iso_date ? "before" }}|{{ b|iso_date == c|iso_date ? "same" }}', [
            'a' => new DateTimeImmutable('2026-12-10'),
            'b' => new DateTimeImmutable('2026-12-11'),
            'c' => '2026-12-11',
        ]));
    }

    public function testAStringAYamlTimestampOrNothing(): void
    {
        self::assertSame('15/11/2026', $this->render('{{ d|calendar_format_date }}', ['d' => '2026-11-15']));
        self::assertSame('15/11/2026', $this->render('{{ d|calendar_format_date }}', ['d' => 1794700800]));
        self::assertSame('11/12/2026 10:30', $this->render('{{ d|user_format_datetime }}', ['d' => '2026-12-11T09:30:00+00:00']));
        self::assertSame('', $this->render('{{ d|app_format_date }}', ['d' => null]));
    }

    public function testAUserFilterTakesTheUserToReadFor(): void
    {
        self::assertSame(
            '18:30|11/12/2026|11/12/2026 18:30|00:30',
            $this->render('{{ d|user_format_time(user: u) }}|{{ d|user_format_date(user: u) }}|{{ d|user_format_datetime(user: u) }}|{{ d|user_format_time }}', ['d' => new DateTimeImmutable('2026-12-11 23:30:00 UTC'), 'u' => new User('America/New_York')]),
        );
    }

    public function testTodayIsTheDayOfTheApp(): void
    {
        self::assertSame('2026', $this->render("{{ app_today()|calendar_format_date('y') }}"));
        self::assertSame('1er janvier 2027', $this->render("{{ app_today()|calendar_format_date('long') }}", [], '2026-12-31 23:30:00 UTC'));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context = [], string $now = '2026-12-11 10:00:00 UTC'): string
    {
        $zones = new TimeZones('Europe/Paris', new UserTimeZoneResolver(null));
        $twig = new Environment(new ArrayLoader(['t' => $template]));
        $twig->addExtension(new TimeExtension(new DateFormatter($zones, 'fr'), new AppCalendar($zones, new MockClock($now))));

        return $twig->render('t', $context);
    }
}
