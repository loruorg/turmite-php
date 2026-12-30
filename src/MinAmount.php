<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

final class MinAmount
{
    private function __construct(
        public readonly string $currencyFrom,
        public readonly string $currencyTo,
        /** The smallest payment, in `currencyFrom`. */
        public readonly string $minAmount,
        /** The smallest payment in the fiat currency of the request, when a rate is available. */
        public readonly ?string $fiatEquivalent,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self($f->string('currency_from'), $f->string('currency_to'), $f->amount('min_amount'), $f->optionalAmount('fiat_equivalent'));
    }
}
