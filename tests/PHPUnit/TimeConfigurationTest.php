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

namespace Silarhi\TimeBundle\Tests\PHPUnit;

use Locale;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\PHPUnit\TimeConfiguration;
use Symfony\Component\DependencyInjection\Container;

final class TimeConfigurationTest extends TestCase
{
    #[Group('bundle')]
    public function testAContainerWithoutTheBundleFailsLoudly(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The kernel of the app does not register Silarhi\TimeBundle\TimeBundle.');

        TimeConfiguration::fromContainer(new Container());
    }

    public function testWithoutALocaleTheDefaultLocaleOfPhp(): void
    {
        self::assertSame(Locale::getDefault(), (new TimeConfiguration('Europe/Paris'))->getLocale());
        self::assertSame('fr', (new TimeConfiguration('Europe/Paris', locale: 'fr'))->getLocale());
    }
}
