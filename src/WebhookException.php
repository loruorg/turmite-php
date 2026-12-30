<?php

declare(strict_types=1);

namespace Turmite;

/**
 * A webhook that you must not use. Answer with `httpStatus()`.
 */
final class WebhookException extends \RuntimeException
{
    public function __construct(
        public readonly WebhookFailure $failure,
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * 400 for a body that is not usable, 401 for a signature that is missing, old or wrong.
     */
    public function httpStatus(): int
    {
        return $this->failure === WebhookFailure::InvalidBody ? 400 : 401;
    }
}
