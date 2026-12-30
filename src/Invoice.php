<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

final class Invoice
{
    private function __construct(
        /** Save it with your order. */
        public readonly string $id,
        public readonly string $tokenId,
        public readonly ?string $orderId,
        public readonly ?string $orderDescription,
        public readonly string $priceAmount,
        public readonly string $priceCurrency,
        public readonly ?string $payCurrency,
        public readonly ?string $ipnCallbackUrl,
        /** Send the customer here. */
        public readonly string $invoiceUrl,
        public readonly ?string $successUrl,
        public readonly ?string $cancelUrl,
        public readonly \DateTimeImmutable $createdAt,
        public readonly \DateTimeImmutable $updatedAt,
        public readonly \DateTimeImmutable $expirationEstimateDate,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self(
            $f->string('id'),
            $f->string('token_id'),
            $f->optionalString('order_id'),
            $f->optionalString('order_description'),
            $f->amount('price_amount'),
            $f->string('price_currency'),
            $f->optionalString('pay_currency'),
            $f->optionalString('ipn_callback_url'),
            $f->string('invoice_url'),
            $f->optionalString('success_url'),
            $f->optionalString('cancel_url'),
            $f->date('created_at'),
            $f->date('updated_at'),
            $f->date('expiration_estimate_date'),
        );
    }
}
