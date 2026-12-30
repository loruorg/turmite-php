<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

/**
 * The payment totals of one ticker.
 */
final class Balance
{
    private function __construct(
        /** The credited amounts, without refunded payments. */
        public readonly string $amount,
        /** The amount still due on open payments. */
        public readonly string $pendingAmount,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self($f->amount('amount'), $f->amount('pendingAmount'));
    }
}
