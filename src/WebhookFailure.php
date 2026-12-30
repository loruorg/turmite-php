<?php

declare(strict_types=1);

namespace Turmite;

enum WebhookFailure: string
{
    case MissingHeader = 'missing_header';
    case InvalidTimestamp = 'invalid_timestamp';
    case TimestampOutOfRange = 'timestamp_out_of_range';
    case InvalidSignature = 'invalid_signature';
    case InvalidBody = 'invalid_body';
}
