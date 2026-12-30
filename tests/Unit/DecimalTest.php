<?php

declare(strict_types=1);

namespace Turmite\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turmite\Internal\Decimal;
use Turmite\Internal\MalformedData;

final class DecimalTest extends TestCase
{
    #[DataProvider('numbers')]
    public function testPlain(string $number, string $plain): void
    {
        self::assertSame($plain, Decimal::plain($number));
    }

    /**
     * @return iterable<array{string, string}>
     */
    public static function numbers(): iterable
    {
        yield ['25', '25'];
        yield ['100.0', '100'];
        yield ['1.50', '1.5'];
        yield ['0', '0'];
        yield ['-0.0', '0'];
        yield ['-0.5', '-0.5'];
        yield ['1e-7', '0.0000001'];
        yield ['1.5e-7', '0.00000015'];
        yield ['12.5e-1', '1.25'];
        yield ['1e+21', '1000000000000000000000'];
        yield ['1.2345E3', '1234.5'];
        yield ['1.2345e2', '123.45'];
        yield ['0.012345678901234567', '0.012345678901234567'];
    }

    #[DataProvider('badNumbers')]
    public function testPlainRefusesOtherText(string $number): void
    {
        $this->expectException(MalformedData::class);

        Decimal::plain($number);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function badNumbers(): iterable
    {
        yield [''];
        yield ['1,5'];
        yield ["1\n"];
        yield ['1e999999999'];
    }

    public function testText(): void
    {
        self::assertSame('49.90', Decimal::text('49.90'));
        self::assertSame('49', Decimal::text(49));
        self::assertSame('49.9', Decimal::text(49.9));
        self::assertSame('0.0000001', Decimal::text(0.0000001));
        $this->expectException(\InvalidArgumentException::class);
        Decimal::text(NAN);
    }
}
