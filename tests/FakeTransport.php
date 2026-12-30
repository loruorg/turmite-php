<?php

declare(strict_types=1);

namespace Turmite\Tests;

use Turmite\Http\Response;
use Turmite\Http\Transport;
use Turmite\Http\TransportException;

final class FakeTransport implements Transport
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string}> */
    public array $requests = [];

    /** @var list<Response|TransportException> */
    private array $answers;

    public function __construct(Response|TransportException ...$answers)
    {
        $this->answers = array_values($answers);
    }

    public function send(string $method, string $url, array $headers, ?string $body): Response
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];
        $answer = array_shift($this->answers) ?? throw new \LogicException('The test has no answer for ' . $url);
        if ($answer instanceof TransportException) {
            throw $answer;
        }

        return $answer;
    }
}
