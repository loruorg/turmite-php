<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

/**
 * One page of listPayments(). The first page is 0.
 */
final class PaymentPage
{
    /**
     * @param list<Payment> $data
     */
    private function __construct(
        public readonly array $data,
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
        return new self($f->list('data', Payment::read(...)), $f->int('limit'), $f->int('page'), $f->int('pagesCount'), $f->int('total'));
    }
}
