<?php

declare(strict_types=1);

namespace Turmite;

/**
 * The values of `payment_status`. A later server version can add one.
 */
final class PaymentStatus
{
    public const WAITING = 'waiting';
    public const CONFIRMING = 'confirming';
    public const CONFIRMED = 'confirmed';
    public const SENDING = 'sending';
    public const PARTIALLY_PAID = 'partially_paid';
    public const FINISHED = 'finished';
    public const FAILED = 'failed';
    public const REFUNDED = 'refunded';
    public const EXPIRED = 'expired';
}
