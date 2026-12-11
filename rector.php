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

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector;
use Rector\Renaming\Rector\Name\RenameClassRector;

return RectorConfig::configure()
    ->withCache(__DIR__ . '/var/tools/rector')
    ->withPaths([
        'src',
        'tests',
    ])
    ->withSkip([
        // Symfony 8.1 moves the bundle classes to DependencyInjection\Kernel: the bundle still supports 7.4
        RenameClassRector::class,
        // read by the rule tests, which expect the errors they hold on their lines
        __DIR__ . '/tests/PHPStan/Data',
        // UserInterface::eraseCredentials() on Symfony 6.4 and 7.x, gone from 8.x
        RemoveEmptyClassMethodRector::class => [
            __DIR__ . '/tests/Fixtures/User.php',
            // read by TimeZoneSwitcherTest through their #[WithTimeZone]
            __DIR__ . '/tests/Fixtures/PHPUnit/InTokyo.php',
        ],
    ])
    ->withPhpSets()
    ->withComposerBased()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
    );
