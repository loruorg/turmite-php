<?php

declare(strict_types=1);

namespace Turmite;

/**
 * The values of a payout `status`. A later server version can add one.
 */
final class PayoutStatus
{
    public const PENDING_APPROVAL = 'pending-approval';
    public const PENDING_OTP_VERIFICATION = 'pending-otp-verification';
    public const PENDING = 'pending';
    public const SIGNING = 'signing';
    public const INITIATED = 'initiated';
    public const SENT = 'sent';
    public const FAILED = 'failed';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';
    public const NEEDS_REVIEW = 'needs-review';
}
