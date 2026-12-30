<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

/**
 * A ticker from fullCurrencies().
 */
final class Currency
{
    private function __construct(
        /** The value for `payCurrency`, such as `usdttrc20`. */
        public readonly string $ticker,
        /** The ticker in upper case. */
        public readonly string $code,
        public readonly string $name,
        /** True when the project of the API key takes this ticker. */
        public readonly bool $enable,
        /** The network code, such as `tron`. */
        public readonly string $network,
        /** The token contract, or null for a native coin. */
        public readonly ?string $smartContract,
        /** The decimals of the coin. */
        public readonly int $networkPrecision,
        /** The sort order. */
        public readonly int $priority,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self(
            $f->string('ticker'),
            $f->string('code'),
            $f->string('name'),
            $f->bool('enable'),
            $f->string('network'),
            $f->optionalString('smart_contract'),
            $f->int('network_precision'),
            $f->int('priority'),
        );
    }
}
