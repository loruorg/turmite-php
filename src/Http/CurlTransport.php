<?php

declare(strict_types=1);

namespace Turmite\Http;

final class CurlTransport implements Transport
{
    /**
     * @param int $timeout Seconds for the whole request.
     */
    public function __construct(private readonly int $timeout = 30)
    {
        if ($timeout < 1) {
            throw new \InvalidArgumentException('The timeout must be 1 second or more.');
        }
    }

    public function send(string $method, string $url, #[\SensitiveParameter] array $headers, #[\SensitiveParameter] ?string $body): Response
    {
        if ($method === '' || $url === '') {
            throw new \InvalidArgumentException('The method and the URL must not be empty.');
        }
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT => $this->timeout,
        ];
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        $curl = curl_init();
        curl_setopt_array($curl, $options);
        $answer = curl_exec($curl);
        if (!is_string($answer)) {
            $timedOut = curl_errno($curl) === CURLE_OPERATION_TIMEDOUT;
            throw new TransportException($timedOut ? "No response in {$this->timeout} s" : curl_error($curl), $timedOut);
        }

        return new Response(curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $answer);
    }
}
