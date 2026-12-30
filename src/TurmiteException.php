<?php

declare(strict_types=1);

namespace Turmite;

/**
 * A failed API request.
 */
final class TurmiteException extends \RuntimeException
{
    /** No response came. */
    public const NETWORK_ERROR = 'NETWORK_ERROR';
    /** No response came in time. */
    public const TIMEOUT = 'TIMEOUT';
    /** The method needs auth() first, or a token. */
    public const TOKEN_REQUIRED = 'TOKEN_REQUIRED';
    /** The answer is not the documented JSON. Check that the base URL is a Turmite server. */
    public const INVALID_RESPONSE = 'INVALID_RESPONSE';

    public function __construct(
        /** The HTTP status, or 0 when no response came. */
        public readonly int $status,
        /** The code of the API, such as `INVALID_REQUEST_PARAMS`, a constant of this class, or `HTTP_<status>`. */
        public readonly string $errorCode,
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }
}
