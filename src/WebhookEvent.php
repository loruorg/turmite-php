<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\Fields;
use Turmite\Internal\MalformedData;

/**
 * A verified webhook: the IPN of a payment or a payout, or an event of a project endpoint.
 */
final class WebhookEvent
{
    private function __construct(
        /** `payment.<status>`, `payout.<status>` or `test`. */
        public readonly string $name,
        public readonly ?Payment $payment,
        public readonly ?Payout $payout,
        /** The delivery ID of a project endpoint event. Null for an IPN. */
        public readonly ?string $deliveryId,
    ) {}

    /**
     * @internal
     */
    public static function read(Fields $f): self
    {
        if ($f->has('event')) {
            $name = $f->string('event');
            $data = $f->object('data');

            return new self(
                $name,
                str_starts_with($name, 'payment.') ? Payment::read($data) : null,
                str_starts_with($name, 'payout.') ? Payout::read($data) : null,
                $f->string('delivery_id'),
            );
        }
        if ($f->has('payment_id')) {
            $payment = Payment::read($f);

            return new self('payment.' . $payment->paymentStatus, $payment, null, null);
        }
        if ($f->has('batch_withdrawal_id')) {
            $payout = Payout::read($f);

            return new self('payout.' . $payout->status, null, $payout, null);
        }

        throw new MalformedData('The body is not a payment, a payout or an event');
    }
}
