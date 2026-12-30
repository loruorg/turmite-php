<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

final class PayoutFee
{
    private function __construct(
        public readonly string $currency,
        /** The amount of the request. */
        public readonly ?string $amount,
        /** The network fee, in `currency`. */
        public readonly string $fee,
        /** The network fee, in `feeCurrency`. */
        public readonly string $networkFee,
        /** The native coin that pays the fee. */
        public readonly string $feeCurrency,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self($f->string('currency'), $f->optionalAmount('amount'), $f->amount('fee'), $f->amount('network_fee'), $f->string('fee_currency'));
    }
}
