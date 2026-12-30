<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

final class Estimate
{
    private function __construct(
        public readonly string $currencyFrom,
        public readonly string $amountFrom,
        public readonly string $currencyTo,
        public readonly string $estimatedAmount,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self($f->string('currency_from'), $f->amount('amount_from'), $f->string('currency_to'), $f->amount('estimated_amount'));
    }
}
