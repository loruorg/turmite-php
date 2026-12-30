<?php

declare(strict_types=1);

namespace Turmite\Http;

/**
 * Sends one HTTP request. It must not follow redirects.
 */
interface Transport
{
    /**
     * @param array<string, string> $headers
     *
     * @throws TransportException When no response came.
     */
    public function send(string $method, string $url, array $headers, ?string $body): Response;
}
