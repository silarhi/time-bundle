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

namespace Silarhi\TimeBundle\PHPUnit;

use function is_array;
use function is_bool;
use function is_string;

use Locale;
use LogicException;
use Silarhi\TimeBundle\Format\DateFormatter;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * The silarhi_time configuration of the app, as the tests read it: TimeZoneExtension reads it from the kernel of the
 * app (KERNEL_CLASS) once per run, so that phpunit.xml and the tests repeat none of it.
 */
final class TimeConfiguration
{
    private static ?self $current = null;

    /**
     * @param array<string, string|array<string, string>> $formats as DateFormatter takes them
     */
    public function __construct(
        public readonly string $appTimeZone,
        public readonly string $systemTimeZone = 'UTC',
        public readonly bool $setPhpTimeZone = false,
        public readonly ?string $locale = null,
        public readonly array $formats = [],
    ) {
    }

    /**
     * The configuration of the run.
     *
     * @throws LogicException when no configuration was read
     */
    public static function get(): self
    {
        return self::$current ?? throw new LogicException('No silarhi_time configuration: register Silarhi\TimeBundle\PHPUnit\TimeZoneExtension in phpunit.xml, with the KERNEL_CLASS of the app or its app_timezone parameter, or give the zone to the method.');
    }

    /** The configuration of the run, null when none was read */
    public static function current(): ?self
    {
        return self::$current;
    }

    /**
     * @return self|null the configuration it replaces
     */
    public static function set(?self $configuration): ?self
    {
        $previous = self::$current;
        self::$current = $configuration;

        return $previous;
    }

    /**
     * @throws LogicException when the container has no silarhi_time configuration
     */
    public static function fromContainer(ContainerInterface $container): self
    {
        if (!$container->hasParameter('silarhi_time.app_timezone')) {
            throw new LogicException('The kernel of the app does not register Silarhi\TimeBundle\TimeBundle.');
        }

        $appTimeZone = $container->getParameter('silarhi_time.app_timezone');
        $systemTimeZone = $container->getParameter('silarhi_time.system_timezone');
        $setPhpTimeZone = $container->getParameter('silarhi_time.set_php_timezone');
        $locale = $container->getParameter('kernel.default_locale');
        $formats = $container->getParameter('silarhi_time.formats');
        if (!is_string($appTimeZone) || !is_string($systemTimeZone) || !is_bool($setPhpTimeZone) || !is_string($locale) || !is_array($formats)) {
            // The bundle sets them from its configuration tree
            throw new LogicException('This code should not be reached!'); // @codeCoverageIgnore
        }

        $namedFormats = [];
        foreach ($formats as $name => $format) {
            if (!is_string($name) || !DateFormatter::isFormat($format)) {
                // The configuration tree keys them by name and validates them
                throw new LogicException('This code should not be reached!'); // @codeCoverageIgnore
            }

            $namedFormats[$name] = $format;
        }

        return new self($appTimeZone, $systemTimeZone, $setPhpTimeZone, $locale, $namedFormats);
    }

    /** The default locale of the app, else the default locale of PHP */
    public function getLocale(): string
    {
        return $this->locale ?? Locale::getDefault();
    }
}
