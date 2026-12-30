<?php

declare(strict_types=1);

namespace Turmite\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The README shows the files that examples/test.sh runs.
 */
final class ReadmeTest extends TestCase
{
    #[DataProvider('files')]
    public function testTheReadmeHasTheExample(string $file): void
    {
        $code = (string) preg_replace('/^<\?php\n\n(?:declare\(strict_types=1\);\n\n)?/', '', (string) file_get_contents(__DIR__ . '/../../examples/' . $file));

        self::assertStringContainsString(rtrim($code), (string) file_get_contents(__DIR__ . '/../../README.md'));
    }

    /**
     * @return iterable<array{string}>
     */
    public static function files(): iterable
    {
        yield ['plain/pay.php'];
        yield ['plain/ipn.php'];
        yield ['laravel/routes/turmite.php'];
        yield ['laravel/app/Http/Controllers/TurmiteController.php'];
        yield ['laravel/app/Providers/AppServiceProvider.php'];
        yield ['symfony/config/turmite.yaml'];
        yield ['symfony/src/Controller/TurmiteController.php'];
    }
}
