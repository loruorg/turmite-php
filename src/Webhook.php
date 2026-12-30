<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Internal\CanonicalJson;
use Turmite\Internal\Fields;
use Turmite\Internal\Json;
use Turmite\Internal\MalformedData;

/**
 * Checks the webhooks of a Turmite server. Give each method the raw request body, before JSON parsing.
 */
final class Webhook
{
    public const TIMESTAMP_HEADER = 'x-turmite-timestamp';
    public const SIGNATURE_HEADER = 'x-turmite-signature';
    /** The default name of the key-sorted HMAC-SHA512 header. Each project can change it. */
    public const IPN_SIGNATURE_HEADER = 'x-turmite-sig';

    private function __construct() {}

    /**
     * Checks the signature and the time of a webhook, then reads its body.
     *
     * @param array<mixed> $headers   Header names with a string or a list of strings, or `$_SERVER`.
     * @param string       $secret    The IPN secret of the project, or the signing secret of the endpoint.
     * @param int          $tolerance The largest accepted clock difference in seconds.
     * @param int|null     $now       The current Unix time, for tests.
     *
     * @throws WebhookException
     */
    public static function verify(
        string $rawBody,
        array $headers,
        #[\SensitiveParameter]
        string $secret,
        int $tolerance = 300,
        ?int $now = null,
    ): WebhookEvent {
        self::verifySignature($rawBody, $headers, $secret, $tolerance, $now);

        try {
            return WebhookEvent::read(Fields::of(Json::decode($rawBody)));
        } catch (MalformedData $e) {
            throw new WebhookException(WebhookFailure::InvalidBody, $e->getMessage(), $e);
        }
    }

    /**
     * Checks `x-turmite-timestamp` and `x-turmite-signature` only, for code that reads the body itself.
     *
     * @param array<mixed> $headers
     *
     * @throws WebhookException
     */
    public static function verifySignature(
        string $rawBody,
        array $headers,
        #[\SensitiveParameter]
        string $secret,
        int $tolerance = 300,
        ?int $now = null,
    ): void {
        self::requireSecret($secret);
        $timestamp = self::header($headers, self::TIMESTAMP_HEADER);
        $signatures = self::header($headers, self::SIGNATURE_HEADER);
        if ($timestamp === '' || $signatures === '') {
            throw new WebhookException(WebhookFailure::MissingHeader, 'The header ' . self::TIMESTAMP_HEADER . ' or ' . self::SIGNATURE_HEADER . ' is missing');
        }
        if (preg_match('/^\d{1,12}$/D', $timestamp) !== 1) {
            throw new WebhookException(WebhookFailure::InvalidTimestamp, 'The header ' . self::TIMESTAMP_HEADER . ' is not a Unix time');
        }
        if (abs(($now ?? time()) - (int) $timestamp) > $tolerance) {
            throw new WebhookException(WebhookFailure::TimestampOutOfRange, 'The webhook timestamp is too old or in the future');
        }

        $expected = 'v1=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $valid = false;
        foreach (preg_split('/[\s,]+/', $signatures) ?: [] as $signature) {
            $valid = hash_equals($expected, strtolower($signature)) || $valid;
        }
        if (!$valid) {
            throw new WebhookException(WebhookFailure::InvalidSignature, 'The webhook signature does not match');
        }
    }

    /**
     * Checks the key-sorted HMAC-SHA512 signature, for code that already uses the header `x-turmite-sig`.
     * This signature has no timestamp, so it does not stop a replay. New code uses verify().
     */
    public static function verifyIpnSignature(string $rawBody, ?string $signature, #[\SensitiveParameter] string $secret): bool
    {
        self::requireSecret($secret);

        try {
            $expected = hash_hmac('sha512', self::canonicalJson($rawBody), $secret);
        } catch (\InvalidArgumentException) {
            return false;
        }

        return hash_equals($expected, strtolower(trim($signature ?? '')));
    }

    /**
     * The JSON that the HMAC-SHA512 signature covers: keys sorted as bytes, no white space, numbers as sent.
     *
     * @throws \InvalidArgumentException When the body is not valid JSON.
     */
    public static function canonicalJson(string $rawBody): string
    {
        try {
            return CanonicalJson::of($rawBody);
        } catch (MalformedData $e) {
            throw new \InvalidArgumentException($e->getMessage(), 0, $e);
        }
    }

    private static function requireSecret(#[\SensitiveParameter] string $secret): void
    {
        if ($secret === '') {
            throw new \InvalidArgumentException('The webhook secret is empty. Set the IPN secret of your Turmite project.');
        }
    }

    /**
     * @param array<mixed> $headers
     */
    private static function header(array $headers, string $name): string
    {
        foreach ($headers as $key => $value) {
            $key = strtolower(str_replace('_', '-', (string) $key));
            if ($key !== $name && $key !== 'http-' . $name) {
                continue;
            }
            $values = array_filter(is_array($value) ? $value : [$value], is_string(...));

            return trim(implode(',', $values));
        }

        return '';
    }
}
