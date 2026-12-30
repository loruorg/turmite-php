<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Decimal;

/**
 * One payment to an address, for createPayout().
 */
final class Withdrawal implements \JsonSerializable
{
    public function __construct(
        public readonly string $address,
        public readonly string $currency,
        public readonly string|int|float $amount,
        /** Your ID of this withdrawal. A second request with the same ID returns the first payout. */
        public readonly ?string $uniqueExternalId = null,
        public readonly ?string $payoutDescription = null,
        public readonly ?string $ipnCallbackUrl = null,
        public readonly ?string $extraId = null,
    ) {}

    /**
     * @return array<string, string>
     */
    public function jsonSerialize(): array
    {
        return array_filter([
            'address' => $this->address,
            'currency' => $this->currency,
            'amount' => Decimal::text($this->amount),
            'unique_external_id' => $this->uniqueExternalId,
            'payout_description' => $this->payoutDescription,
            'ipn_callback_url' => $this->ipnCallbackUrl,
            'extra_id' => $this->extraId,
        ], static fn(?string $value): bool => $value !== null);
    }
}
