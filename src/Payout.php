<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

final class Payout
{
    private function __construct(
        public readonly string $id,
        public readonly string $batchWithdrawalId,
        public readonly string $address,
        public readonly ?string $extraId,
        public readonly string $currency,
        public readonly string $network,
        public readonly string $amount,
        /** The network fee, in `feeCurrency`. */
        public readonly ?string $fee,
        public readonly string $feeCurrency,
        /** One of the PayoutStatus values. */
        public readonly string $status,
        /** The transaction hash. */
        public readonly ?string $hash,
        public readonly ?string $error,
        public readonly ?string $ipnCallbackUrl,
        public readonly ?string $payoutDescription,
        public readonly ?string $uniqueExternalId,
        public readonly \DateTimeImmutable $createdAt,
        public readonly ?\DateTimeImmutable $requestedAt,
        public readonly \DateTimeImmutable $updatedAt,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self(
            $f->string('id'),
            $f->string('batch_withdrawal_id'),
            $f->string('address'),
            $f->optionalString('extra_id'),
            $f->string('currency'),
            $f->string('network'),
            $f->amount('amount'),
            $f->optionalAmount('fee'),
            $f->string('fee_currency'),
            $f->string('status'),
            $f->optionalString('hash'),
            $f->optionalString('error'),
            $f->optionalString('ipn_callback_url'),
            $f->optionalString('payout_description'),
            $f->optionalString('unique_external_id'),
            $f->date('created_at'),
            $f->optionalDate('requested_at'),
            $f->date('updated_at'),
        );
    }
}
