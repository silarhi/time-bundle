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

namespace Silarhi\TimeBundle\Tests\PHPStan;

use function dirname;
use function escapeshellarg;
use function exec;
use function file_put_contents;
use function implode;
use function is_array;
use function is_string;
use function json_decode;

use const PHP_BINARY;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function str_starts_with;
use function strpos;
use function substr;
use function sys_get_temp_dir;
use function tempnam;

/** extension.neon, as phpstan/extension-installer registers it: each rule behind its switch, all off by default */
final class ExtensionTest extends TestCase
{
    /**
     * @param array<string, bool> $switches
     * @param array<string, int>  $expected the errors by identifier
     */
    #[DataProvider('switches')]
    public function testTheSwitches(array $switches, array $expected): void
    {
        self::assertSame($expected, $this->analyse($switches));
    }

    /** @return iterable<string, array{array<string, bool>, array<string, int>}> */
    public static function switches(): iterable
    {
        yield 'off by default' => [[], []];
        yield 'all the rules' => [['allRules' => true], ['silarhiTime.clock' => 12, 'silarhiTime.midnight' => 4, 'silarhiTime.zoneName' => 3, 'silarhiTime.intlZone' => 5]];
        yield 'one rule' => [['zoneName' => true], ['silarhiTime.zoneName' => 3]];
        yield 'midnight alone' => [['midnight' => true], ['silarhiTime.midnight' => 4]];
        yield 'all but one' => [['allRules' => true, 'intlZone' => false], ['silarhiTime.clock' => 12, 'silarhiTime.midnight' => 4, 'silarhiTime.zoneName' => 3]];
    }

    /**
     * @param array<string, bool> $switches
     *
     * @return array<string, int>
     */
    private function analyse(array $switches): array
    {
        $root = dirname(__DIR__, 2);
        // PHPStan reads a configuration by its .neon extension
        $config = tempnam(sys_get_temp_dir(), 'silarhi-time-phpstan') . '.neon';
        $lines = ['includes:', '    - ' . $root . '/extension.neon', 'parameters:', '    level: 0', '    tmpDir: ' . sys_get_temp_dir() . '/silarhi-time-phpstan'];
        if ([] !== $switches) {
            $lines[] = '    silarhiTime:';
            foreach ($switches as $name => $value) {
                $lines[] = '        ' . $name . ': ' . ($value ? 'true' : 'false');
            }
        }
        file_put_contents($config, implode("\n", $lines) . "\n");

        exec(implode(' ', [
            escapeshellarg(PHP_BINARY),
            escapeshellarg($root . '/vendor/bin/phpstan'),
            'analyse', '--no-progress', '--error-format=json', '--memory-limit=512M',
            '--configuration', escapeshellarg($config),
            escapeshellarg(__DIR__ . '/Data/clock.php'),
            escapeshellarg(__DIR__ . '/Data/midnight.php'),
            escapeshellarg(__DIR__ . '/Data/zones.php'),
            '2>/dev/null',
        ]), $output);

        // PHPStan may print instructions before its report, for an AI agent running it
        $report = implode("\n", $output);
        $result = json_decode(substr($report, (int) strpos($report, '{"totals"')), true);
        self::assertIsArray($result, $report);

        // Only the rules of the bundle: PHPStan's own checks of the fixtures change with the PHP version
        $identifiers = [];
        foreach (is_array($result['files'] ?? null) ? $result['files'] : [] as $file) {
            foreach (is_array($file) && is_array($file['messages'] ?? null) ? $file['messages'] : [] as $message) {
                $identifier = is_array($message) ? $message['identifier'] ?? null : null;
                if (is_string($identifier) && str_starts_with($identifier, 'silarhiTime.')) {
                    $identifiers[$identifier] = ($identifiers[$identifier] ?? 0) + 1;
                }
            }
        }

        return $identifiers;
    }
}
