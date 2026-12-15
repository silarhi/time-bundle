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

namespace Silarhi\TimeBundle\Tests\Functional;

use function class_exists;
use function date_default_timezone_get;
use function date_default_timezone_set;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Types\DateTimeUtcImmutableType;

use function is_array;

use Locale;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

use function restore_exception_handler;
use function set_exception_handler;

use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Doctrine\Type\MutableDateTimeUtcType;
use Silarhi\TimeBundle\EasyAdmin\TimeZoneFieldConfigurator;
use Silarhi\TimeBundle\Form\Type\AppDayType;
use Silarhi\TimeBundle\Tests\Fixtures\NewYorkTimeZoneResolver;
use Silarhi\TimeBundle\Tests\Fixtures\TestKernel;
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\EventListener\LocaleAwareListener;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

use function sys_get_temp_dir;

use Twig\Environment;

#[Group('bundle')]
final class TimeBundleTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        (new Filesystem())->remove(sys_get_temp_dir() . '/silarhi-time-bundle');
    }

    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set('UTC');
        AppCalendar::set(null);
        Clock::set(new NativeClock());

        // FrameworkBundle 6.4 registers its error handler when the kernel boots, 7.x no longer does
        $handler = set_exception_handler(null);
        restore_exception_handler();
        if (is_array($handler) && $handler[0] instanceof ErrorHandler) {
            restore_exception_handler();
        }
    }

    public function testTheKernelSetsTheCalendarOfTheAppUntilItShutsDown(): void
    {
        $kernel = new TestKernel(['app_timezone' => 'Europe/Paris']);
        $kernel->boot();

        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        self::assertSame($container->get(AppCalendar::class), AppCalendar::get());

        $kernel->shutdown();
        $this->expectException(LogicException::class);
        AppCalendar::get();
    }

    public function testTheCalendarReadsTheClockOfTheApp(): void
    {
        Clock::set(new MockClock('2000-01-01 23:30 UTC'));
        $kernel = new TestKernel(['app_timezone' => 'Europe/Paris']);
        $kernel->boot();

        self::assertSame('2000-01-02', AppCalendar::get()->today()->format('Y-m-d'));
        $kernel->shutdown();
    }

    /** An app without symfony/clock: the system clock, which MockClock does not move */
    public function testWithoutTheClockOfTheAppTheCalendarReadsTheSystemClock(): void
    {
        Clock::set(new MockClock('2000-01-01 23:30 UTC'));
        $kernel = new TestKernel(['app_timezone' => 'Europe/Paris'], false);
        $kernel->boot();

        self::assertFalse($kernel->getContainer()->has('clock'));
        self::assertSame((new NativeClock('Europe/Paris'))->now()->format('Y-m-d'), AppCalendar::get()->today()->format('Y-m-d'));
        $kernel->shutdown();
    }

    public function testTheKernelGivesBackTheCalendarOfTheTestWhenItShutsDown(): void
    {
        $calendar = new AppCalendar(new TimeZones('Asia/Tokyo', new UserTimeZoneResolver(null)), new MockClock());
        AppCalendar::set($calendar);
        $kernel = new TestKernel(['app_timezone' => 'Europe/Paris']);
        $kernel->boot();
        self::assertNotSame($calendar, AppCalendar::get());

        $kernel->shutdown();
        self::assertSame($calendar, AppCalendar::get());
    }

    public function testTheDefaultsChangeNothingStored(): void
    {
        date_default_timezone_set('Europe/Paris');
        $container = $this->boot(['app_timezone' => 'Europe/Paris']);

        self::assertSame('Europe/Paris', date_default_timezone_get());
        self::assertArrayNotHasKey('datetime_immutable', $this->doctrineTypes($container));
        self::assertSame('2026-12-11T10:30:00+01:00', $this->serialize($container, new DateTimeImmutable('2026-12-11 10:30:00')));
    }

    public function testTheTemplatesReadTheFilters(): void
    {
        $twig = $this->boot(['app_timezone' => 'Europe/Paris', 'formats' => ['seconds' => 'dd/MM/y HH:mm:ss']])->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        self::assertSame('11/12/2026 10:30:15', $twig->createTemplate("{{ d|user_format_datetime('seconds') }}")->render(['d' => new DateTimeImmutable('2026-12-11 09:30:15 UTC')]));
    }

    public function testTheTemplatesWriteInTheLocaleOfTheRequest(): void
    {
        $container = $this->boot(['app_timezone' => 'Europe/Paris']);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $listener = $container->get('locale_aware_listener');
        self::assertInstanceOf(LocaleAwareListener::class, $listener);
        $template = $twig->createTemplate("{{ d|user_format_date('long') }}");
        $date = new DateTimeImmutable('2026-12-11 09:30:00 UTC');

        self::assertSame('11 décembre 2026', $template->render(['d' => $date]));
        $request = new Request();
        $previousLocale = Locale::getDefault();
        try {
            $request->setLocale('en');
            $listener->onKernelRequest(new RequestEvent(self::createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST));
        } finally {
            Locale::setDefault($previousLocale);
        }

        self::assertSame('December 11, 2026', $template->render(['d' => $date]));
    }

    public function testTheTemplatesReadTheFormatsByLocale(): void
    {
        $twig = $this->boot(['app_timezone' => 'Europe/Paris', 'formats' => ['receipt' => ['fr' => "dd/MM/y 'à' HH:mm", 'skeleton' => 'ddMMyHHmm']]])->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        self::assertSame('11/12/2026 à 10:30', $twig->createTemplate("{{ d|user_format_datetime('receipt') }}")->render(['d' => new DateTimeImmutable('2026-12-11 09:30:15 UTC')]));
    }

    public function testAFormatThatIsNotOneFailsLoudly(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('is not a format');

        $this->boot(['app_timezone' => 'Europe/Paris', 'formats' => ['receipt' => ['fr' => ['dd/MM/y']]]]);
    }

    public function testTheDefaultResolverReadsTheUser(): void
    {
        $zones = $this->boot(['app_timezone' => 'Europe/Paris'])->get('test.time_zones');
        self::assertInstanceOf(TimeZones::class, $zones);

        self::assertSame('Europe/Berlin', $zones->forUser(new User('Europe/Berlin'))->getName());
        self::assertSame('Europe/Paris', $zones->user()->getName());
    }

    public function testTheEasyAdminFieldsGetTheirZone(): void
    {
        self::assertInstanceOf(TimeZoneFieldConfigurator::class, $this->boot(['app_timezone' => 'Europe/Paris'])->get('test.time_zone_field_configurator'));
    }

    public function testAResolverGivesTheUserZone(): void
    {
        $twig = $this->boot(['app_timezone' => 'Europe/Paris', 'user_timezone_resolver' => NewYorkTimeZoneResolver::class])->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        self::assertSame('04:30|10:30', $twig->createTemplate('{{ d|user_format_time }}|{{ d|app_format_time }}')->render(['d' => new DateTimeImmutable('2026-12-11 09:30:00 UTC')]));
    }

    public function testAServiceThatIsNotAResolverFailsLoudly(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The service "not_a_resolver" of silarhi_time.user_timezone_resolver must implement');

        $this->boot(['app_timezone' => 'Europe/Paris', 'user_timezone_resolver' => 'not_a_resolver']);
    }

    public function testAResolverThatDoesNotExistFailsLoudly(): void
    {
        $this->expectException(ServiceNotFoundException::class);

        $this->boot(['app_timezone' => 'Europe/Paris', 'user_timezone_resolver' => 'App\\Missing\\Resolver']);
    }

    public function testTheForms(): void
    {
        $forms = $this->boot(['app_timezone' => 'Europe/Paris'])->get('test.form_factory');
        self::assertInstanceOf(FormFactoryInterface::class, $forms);

        $dateTime = $forms->create(DateTimeType::class, null, ['widget' => 'single_text', 'input' => 'datetime_immutable']);
        $dateTime->submit('2026-12-11T10:30');
        self::assertSame('Europe/Paris', $dateTime->getConfig()->getOption('view_timezone'));
        self::assertEquals(new DateTimeImmutable('2026-12-11 09:30:00 UTC'), $dateTime->getData());

        $day = $forms->create(AppDayType::class);
        $day->submit('2027-01-15');
        self::assertEquals(new DateTimeImmutable('2027-01-15', new DateTimeZone('Europe/Paris')), $day->getData());
        self::assertSame('2027-01-15', $forms->create(AppDayType::class, $day->getData())->createView()->vars['value']);
    }

    public function testTheDoctrineUtcTypes(): void
    {
        if (!class_exists(DateTimeUtcImmutableType::class)) {
            $this->expectExceptionMessage('silarhi_time.doctrine_utc_types needs the UTC types of doctrine/dbal 4.5 or later');
        }

        $container = $this->boot(['app_timezone' => 'Europe/Paris', 'doctrine_utc_types' => true]);

        self::assertSame(['class' => DateTimeUtcImmutableType::class], $this->doctrineTypes($container)['datetime_immutable']);
        self::assertSame(['class' => MutableDateTimeUtcType::class], $this->doctrineTypes($container)['datetime']);
    }

    public function testTheSwitchesTurnOnUtcForPhpAndTheSerializer(): void
    {
        date_default_timezone_set('Europe/Paris');
        $container = $this->boot(['app_timezone' => 'Europe/Paris', 'set_php_timezone' => true, 'serializer_utc' => true]);

        self::assertSame('UTC', date_default_timezone_get());
        self::assertSame('2026-12-11T09:30:00Z', $this->serialize($container, new DateTimeImmutable('2026-12-11 10:30:00', new DateTimeZone('Europe/Paris'))));
    }

    public function testTheKernelGivesBackThePhpZoneWhenItShutsDown(): void
    {
        date_default_timezone_set('Pacific/Kiritimati');
        $kernel = new TestKernel(['app_timezone' => 'Europe/Paris', 'set_php_timezone' => true]);
        $kernel->boot();
        self::assertSame('UTC', date_default_timezone_get());

        $kernel->shutdown();

        self::assertSame('Pacific/Kiritimati', date_default_timezone_get());
    }

    public function testTheSystemZoneOfTheConfiguration(): void
    {
        date_default_timezone_set('UTC');
        $container = $this->boot(['app_timezone' => 'Europe/Paris', 'system_timezone' => 'America/New_York', 'set_php_timezone' => true]);

        $zones = $container->get('test.time_zones');
        self::assertInstanceOf(TimeZones::class, $zones);
        self::assertSame('America/New_York', $zones->system()->getName());
        self::assertSame('America/New_York', date_default_timezone_get());
    }

    public function testTheSystemZoneOfBefore03FailsWithItsReplacement(): void
    {
        $this->expectExceptionMessage('system_timezone is a zone since 0.3 ("UTC" by default): set_php_timezone sets PHP\'s zone to it');

        $this->boot(['app_timezone' => 'Europe/Paris', 'system_timezone' => true]);
    }

    public function testAnUnknownSystemZoneFailsLoudly(): void
    {
        $this->expectExceptionMessage('"Olympus" is not a time zone identifier');

        $this->boot(['app_timezone' => 'Europe/Paris', 'system_timezone' => 'Olympus']);
    }

    public function testTheDoctrineUtcTypesNeedAUtcSystemZone(): void
    {
        // Before DBAL 4.5, the types fail first, before the configuration is processed
        $this->expectExceptionMessage(class_exists(DateTimeUtcImmutableType::class) ? 'doctrine_utc_types stores the instants in UTC: system_timezone must be UTC' : 'silarhi_time.doctrine_utc_types needs the UTC types of doctrine/dbal 4.5 or later');

        $this->boot(['app_timezone' => 'Europe/Paris', 'system_timezone' => 'Europe/Paris', 'doctrine_utc_types' => true]);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function boot(array $config): ContainerInterface
    {
        $kernel = new TestKernel($config);
        $kernel->boot();

        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);

        return $container;
    }

    /** @return array<mixed> */
    private function doctrineTypes(ContainerInterface $container): array
    {
        $types = $container->getParameter('doctrine.dbal.connection_factory.types');
        self::assertIsArray($types);

        return $types;
    }

    private function serialize(ContainerInterface $container, DateTimeImmutable $date): mixed
    {
        $serializer = $container->get('test.serializer');
        self::assertInstanceOf(NormalizerInterface::class, $serializer);

        return $serializer->normalize($date);
    }
}
