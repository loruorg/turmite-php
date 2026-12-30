<?php

declare(strict_types=1);

namespace Turmite\Internal;

/**
 * Amounts as decimal text, because a float cannot hold each amount of an 18-decimal coin.
 *
 * @internal
 */
final class Decimal
{
    private const MAX_EXPONENT = 400;

    /**
     * Writes a JSON number without an exponent and without zeros at the end: `1.5e-7` is `0.00000015`.
     */
    public static function plain(string $number): string
    {
        if (preg_match('/^(-?)(\d+)(?:\.(\d+))?(?:[eE]([+-]?\d+))?$/D', $number, $m) !== 1) {
            throw new MalformedData('Not a number: ' . $number);
        }
        $integer = $m[2];
        $fraction = $m[3] ?? '';
        $exponent = (int) ($m[4] ?? '0');
        if (abs($exponent) > self::MAX_EXPONENT) {
            throw new MalformedData('The number is out of range: ' . $number);
        }
        if ($exponent > 0) {
            $fraction = str_pad($fraction, $exponent, '0');
            $integer .= substr($fraction, 0, $exponent);
            $fraction = substr($fraction, $exponent);
        } elseif ($exponent < 0) {
            $integer = str_pad($integer, 1 - $exponent, '0', STR_PAD_LEFT);
            $fraction = substr($integer, $exponent) . $fraction;
            $integer = substr($integer, 0, $exponent);
        }
        $integer = ltrim($integer, '0');
        $fraction = rtrim($fraction, '0');
        $text = ($integer === '' ? '0' : $integer) . ($fraction === '' ? '' : '.' . $fraction);

        return $text === '0' ? '0' : $m[1] . $text;
    }

    /**
     * The text of an amount in a request.
     */
    public static function text(string|int|float $amount): string
    {
        if (!is_float($amount)) {
            return (string) $amount;
        }
        if (!is_finite($amount)) {
            throw new \InvalidArgumentException('The amount must be a finite number.');
        }

        return self::plain(json_encode($amount, JSON_THROW_ON_ERROR));
    }
}
