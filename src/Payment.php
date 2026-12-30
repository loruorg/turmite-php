<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;

/**
 * A payment from the API or from a webhook. Amounts are decimal strings, and both IDs are strings in each case.
 */
final class Payment
{
    private function __construct(
        public readonly string $paymentId,
        public readonly string $purchaseId,
        public readonly ?string $invoiceId,
        /** One of the PaymentStatus values. */
        public readonly string $paymentStatus,
        public readonly string $payAddress,
        public readonly string $priceAmount,
        public readonly string $priceCurrency,
        public readonly string $payAmount,
        /** All deposits seen so far, confirmed or not. */
        public readonly string $actuallyPaid,
        public readonly string $payCurrency,
        public readonly ?string $orderId,
        public readonly ?string $orderDescription,
        /** The confirmed amount credited to the project. */
        public readonly ?string $outcomeAmount,
        public readonly string $outcomeCurrency,
        public readonly string $network,
        /** The decimals of the pay currency. */
        public readonly int $networkPrecision,
        /** The token contract, or null for a native coin. */
        public readonly ?string $smartContract,
        /** The latest deposit transaction. */
        public readonly ?string $payinHash,
        /** The latest transaction that moved the funds to your wallet. */
        public readonly ?string $payoutHash,
        /** The hosted payment page. */
        public readonly string $paymentUrl,
        public readonly \DateTimeImmutable $createdAt,
        public readonly \DateTimeImmutable $updatedAt,
        public readonly \DateTimeImmutable $expirationEstimateDate,
        /** The outcome amount after the first credit, the pay amount before it. Null from a server before 0.5. */
        public readonly ?string $amountReceived,
        /** The amount paid, in the price currency. Null from a server before 0.5. */
        public readonly ?string $actuallyPaidAtFiat,
        /** The network fee of the sweeps to your wallet. Null from a server before 0.5. */
        public readonly ?string $withdrawalFee,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        return new self(
            $f->string('payment_id'),
            $f->string('purchase_id'),
            $f->optionalString('invoice_id'),
            $f->string('payment_status'),
            $f->string('pay_address'),
            $f->amount('price_amount'),
            $f->string('price_currency'),
            $f->amount('pay_amount'),
            $f->amount('actually_paid'),
            $f->string('pay_currency'),
            $f->optionalString('order_id'),
            $f->optionalString('order_description'),
            $f->optionalAmount('outcome_amount'),
            $f->string('outcome_currency'),
            $f->string('network'),
            $f->int('network_precision'),
            $f->optionalString('smart_contract'),
            $f->optionalString('payin_hash'),
            $f->optionalString('payout_hash'),
            $f->string('payment_url'),
            $f->date('created_at'),
            $f->date('updated_at'),
            $f->date('expiration_estimate_date'),
            $f->optionalAmount('amount_received'),
            $f->optionalAmount('actually_paid_at_fiat'),
            $f->has('fee') ? $f->object('fee')->amount('withdrawalFee') : null,
        );
    }

    /**
     * True only for the status `finished`. Ship the order only then.
     */
    public function isPaid(): bool
    {
        return $this->paymentStatus === PaymentStatus::FINISHED;
    }
}
