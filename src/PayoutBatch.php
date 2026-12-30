<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

final class PayoutBatch
{
    /**
     * @param list<Payout> $withdrawals
     */
    private function __construct(
        public readonly string $id,
        public readonly array $withdrawals,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self($f->string('id'), $f->list('withdrawals', Payout::read(...)));
    }
}
