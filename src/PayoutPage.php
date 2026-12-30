<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

/**
 * One page of listPayouts(). The first page is 0.
 */
final class PayoutPage
{
    /**
     * @param list<Payout> $payouts
     */
    private function __construct(
        public readonly array $payouts,
        public readonly int $limit,
        public readonly int $page,
        public readonly int $pagesCount,
        public readonly int $total,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self($f->list('payouts', Payout::read(...)), $f->int('limit'), $f->int('page'), $f->int('pagesCount'), $f->int('total'));
    }
}
