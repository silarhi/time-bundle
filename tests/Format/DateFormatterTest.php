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

namespace Silarhi\TimeBundle\Tests\Format;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Exception\InvalidFormatException;
use Silarhi\TimeBundle\Format\DateFormatter;
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;

final class DateFormatterTest extends TestCase
{
    public function testAnInstantIsReadInTheAppAndTheUserZone(): void
    {
        $formatter = $this->formatter();
        // 23:30 UTC is the next day in Paris
        $instant = new DateTimeImmutable('2026-12-11 23:30:00 UTC');

        self::assertSame('12/12/2026', $formatter->appDate($instant));
        self::assertSame('12/12/2026 00:30', $formatter->appDateTime($instant));
        self::assertSame('00:30', $formatter->appTime($instant));
        self::assertSame('12/12/2026', $formatter->userDate($instant));
        self::assertSame('12/12/2026 00:30', $formatter->userDateTime($instant));
        self::assertSame('00:30', $formatter->userTime($instant));
    }

    public function testAUserGivenReadsInTheirZone(): void
    {
        $instant = new DateTimeImmutable('2026-12-11 23:30:00 UTC');
        $user = new User('America/New_York');

        self::assertSame('11/12/2026', $this->formatter()->userDateFor($instant, $user));
        self::assertSame('11/12/2026 18:30', $this->formatter()->userDateTimeFor($instant, $user));
        self::assertSame('18:30', $this->formatter()->userTimeFor($instant, $user));
        self::assertSame('12/12/2026', $this->formatter()->appDate($instant));
    }

    public function testAFormatterKeptForAZoneAndAPatternServesNoOther(): void
    {
        $formatter = $this->formatter();
        $instant = new DateTimeImmutable('2026-12-11 23:30:00 UTC');
        $user = new User('America/New_York');

        // The same pattern in two zones, then the same zone with two patterns, each asked twice
        foreach ([1, 2] as $ignored) {
            self::assertSame('12/12/2026 00:30', $formatter->appDateTime($instant));
            self::assertSame('11/12/2026 18:30', $formatter->userDateTimeFor($instant, $user));
            self::assertSame('00:30', $formatter->appTime($instant));
            self::assertSame('11/12/2026', $formatter->calendarDate(new DateTimeImmutable('2026-12-11', new DateTimeZone('Asia/Tokyo'))));
        }
    }

    public function testTheDstChangesMoveTheHour(): void
    {
        self::assertSame('29/03/2026 03:30', $this->formatter()->userDateTime(new DateTimeImmutable('2026-03-29 01:30:00 UTC')));
        self::assertSame('25/10/2026 02:30', $this->formatter()->userDateTime(new DateTimeImmutable('2026-10-25 01:30:00 UTC')));
    }

    public function testACalendarValueIsNeverConverted(): void
    {
        $formatter = $this->formatter();

        self::assertSame('11/12/2026', $formatter->calendarDate(new DateTimeImmutable('2026-12-11', new DateTimeZone('UTC'))));
        self::assertSame('11/12/2026', $formatter->calendarDate(new DateTimeImmutable('2026-12-11', new DateTimeZone('America/New_York'))));
        self::assertSame('2026-12-11', $formatter->calendarDate(new DateTimeImmutable('2026-12-11', new DateTimeZone('Pacific/Kiritimati')), 'y-MM-dd'));
    }

    public function testTheLongDateWritesTheFirstAsAnOrdinalInFrench(): void
    {
        self::assertSame('1er novembre 2026', $this->formatter()->appDate(new DateTimeImmutable('2026-10-31 23:00:00 UTC'), DateFormatter::LONG));
        self::assertSame('15 novembre 2026', $this->formatter()->appDate(new DateTimeImmutable('2026-11-15 10:00:00 UTC'), DateFormatter::LONG));
        self::assertSame('1er décembre 2026', $this->formatter()->calendarDate(new DateTimeImmutable('2026-12-01'), DateFormatter::LONG));
        self::assertSame('December 1, 2026', $this->formatter('en')->calendarDate(new DateTimeImmutable('2026-12-01'), DateFormatter::LONG));
    }

    public function testTheDefaultFormatsFollowTheLocale(): void
    {
        $instant = new DateTimeImmutable('2026-12-11 09:30:00 UTC');

        self::assertSame('12/11/2026', $this->formatter('en')->userDate($instant));
        self::assertSame('11/12/2026', $this->formatter('en_GB')->userDate($instant));
        self::assertSame('11.12.2026', $this->formatter('de')->userDate($instant));
        self::assertSame('10:30', $this->formatter('de')->userTime($instant));
        self::assertSame('11. Dezember 2026', $this->formatter('de')->userDate($instant, DateFormatter::LONG));
        self::assertSame('11 de diciembre de 2026', $this->formatter('es')->userDate($instant, DateFormatter::LONG));
    }

    public function testTheLocaleSetForARequestServesTheNextDates(): void
    {
        $formatter = $this->formatter();
        $instant = new DateTimeImmutable('2026-12-01 09:30:00 UTC');

        // The formatters kept for one locale serve no other
        self::assertSame('01/12/2026', $formatter->userDate($instant));
        self::assertSame('1er décembre 2026', $formatter->userDate($instant, DateFormatter::LONG));
        $formatter->setLocale('en');
        self::assertSame('en', $formatter->getLocale());
        self::assertSame('12/01/2026', $formatter->userDate($instant));
        self::assertSame('December 1, 2026', $formatter->userDate($instant, DateFormatter::LONG));
        $formatter->setLocale('fr');
        self::assertSame('01/12/2026', $formatter->userDate($instant));
        self::assertSame('1er décembre 2026', $formatter->userDate($instant, DateFormatter::LONG));
    }

    public function testAPatternOfTheConfigurationIsWrittenAsItIsInEveryLocale(): void
    {
        $formatter = new DateFormatter(new TimeZones('Europe/Paris', new UserTimeZoneResolver(null)), 'en', [DateFormatter::DATE => 'dd/MM/y', DateFormatter::LONG => 'd MMMM y']);
        $instant = new DateTimeImmutable('2026-12-11 09:30:00 UTC');

        self::assertSame('11/12/2026', $formatter->userDate($instant));
        self::assertSame('11 December 2026', $formatter->userDate($instant, DateFormatter::LONG));
        self::assertSame('12/11/2026 10:30', $formatter->userDateTime($instant, 'MM/dd/y HH:mm'));
    }

    public function testAFormatIsANameOrAPattern(): void
    {
        $formatter = new DateFormatter(new TimeZones('Europe/Paris', new UserTimeZoneResolver(null)), 'fr', ['seconds' => 'dd/MM/y HH:mm:ss']);
        $instant = new DateTimeImmutable('2026-12-11 09:30:15 UTC');

        self::assertSame('11/12/2026 10:30:15', $formatter->userDateTime($instant, 'seconds'));
        self::assertSame('11/12/2026 à 10:30', $formatter->userDateTime($instant, 'dd/MM/y à HH:mm'));
    }

    public function testASkeletonIsWrittenInTheOrderOfEachLocale(): void
    {
        $formats = ['seconds' => [DateFormatter::SKELETON => 'ddMMyHHmmss']];
        $instant = new DateTimeImmutable('2026-12-01 09:30:15 UTC');

        self::assertSame('01/12/2026 10:30:15', $this->formatter('fr', $formats)->userDateTime($instant, 'seconds'));
        self::assertSame('12/01/2026, 10:30:15', $this->formatter('en', $formats)->userDateTime($instant, 'seconds'));
        self::assertSame('01.12.2026, 10:30:15', $this->formatter('de', $formats)->userDateTime($instant, 'seconds'));
    }

    public function testThePatternOfTheLocaleElseOfItsLanguageElseTheSkeleton(): void
    {
        $formats = ['receipt' => [
            'fr' => "dd/MM/y 'à' HH:mm",
            'fr-CA' => "y-MM-dd 'à' HH 'h' mm",
            'en' => "MM/dd/y 'at' HH:mm",
            DateFormatter::SKELETON => 'ddMMyHHmm',
        ]];
        $instant = new DateTimeImmutable('2026-12-01 09:30:15 UTC');

        self::assertSame('01/12/2026 à 10:30', $this->formatter('fr', $formats)->userDateTime($instant, 'receipt'));
        self::assertSame('01/12/2026 à 10:30', $this->formatter('fr_FR', $formats)->userDateTime($instant, 'receipt'));
        // "fr-CA" and "fr_CA" are the same locale
        self::assertSame('2026-12-01 à 10 h 30', $this->formatter('fr_CA', $formats)->userDateTime($instant, 'receipt'));
        self::assertSame('2026-12-01 à 10 h 30', $this->formatter('fr-CA', $formats)->userDateTime($instant, 'receipt'));
        self::assertSame('12/01/2026 at 10:30', $this->formatter('en_GB', $formats)->userDateTime($instant, 'receipt'));
        self::assertSame('01.12.2026, 10:30', $this->formatter('de', $formats)->userDateTime($instant, 'receipt'));
    }

    public function testADefaultNameKeepsItsSkeletonForTheLocalesItDoesNotList(): void
    {
        $formatter = $this->formatter('fr', [DateFormatter::DATE => ['fr' => 'd/M/y']]);
        $instant = new DateTimeImmutable('2026-12-01 09:30:00 UTC');

        self::assertSame('1/12/2026', $formatter->userDate($instant));
        $formatter->setLocale('en');
        self::assertSame('12/01/2026', $formatter->userDate($instant));
    }

    public function testAFormatWithoutAPatternForTheLocaleNorASkeletonFailsLoudly(): void
    {
        $formatter = $this->formatter('de', ['receipt' => ['fr' => "dd/MM/y 'à' HH:mm"]]);

        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('Unable to write the format "receipt" in the locale "de"');

        $formatter->userDateTime(new DateTimeImmutable('2026-12-01 09:30:00 UTC'), 'receipt');
    }

    /**
     * @return iterable<string, array{mixed, bool}>
     */
    public static function formatProvider(): iterable
    {
        yield 'a pattern' => ['dd/MM/y', true];
        yield 'patterns by locale and a skeleton' => [['fr' => 'dd/MM/y', DateFormatter::SKELETON => 'ddMMy'], true];
        yield 'an empty pattern' => ['', false];
        yield 'no pattern' => [[], false];
        yield 'a list' => [['dd/MM/y'], false];
        yield 'a pattern that is not a string' => [['fr' => ['dd/MM/y']], false];
        yield 'an empty pattern of a locale' => [['fr' => ''], false];
        yield 'a number' => [12, false];
    }

    #[DataProvider('formatProvider')]
    public function testAFormatIsAPatternOrPatternsByLocale(mixed $format, bool $expected): void
    {
        self::assertSame($expected, DateFormatter::isFormat($format));
    }

    public function testAMachineReadsRfc3339InUtc(): void
    {
        self::assertSame('2026-12-11T09:30:00Z', $this->formatter()->isoDateTime(new DateTimeImmutable('2026-12-11 10:30:00', new DateTimeZone('Europe/Paris'))));
    }

    public function testAMachineReadsADayAsItIs(): void
    {
        // A calendar value of another zone keeps its day; an instant gives the day of its own zone
        self::assertSame('2026-12-11', $this->formatter()->isoDate(new DateTimeImmutable('2026-12-11', new DateTimeZone('Pacific/Kiritimati'))));
        self::assertSame('2026-12-11', $this->formatter()->isoDate(new DateTimeImmutable('2026-12-11 23:30:00 UTC')));
    }

    /**
     * @param array<string, string|array<string, string>> $formats
     */
    private function formatter(string $locale = 'fr', array $formats = []): DateFormatter
    {
        return new DateFormatter(new TimeZones('Europe/Paris', new UserTimeZoneResolver(null)), $locale, $formats);
    }
}
