<?php

declare(strict_types=1);

namespace Turmite\Internal;

/**
 * @internal
 */
final class Json
{
    /**
     * Decodes JSON. Each number becomes a string with the same text, so no digit is lost.
     *
     * @throws MalformedData
     */
    public static function decode(string $json): mixed
    {
        try {
            json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $quoted = preg_replace('/"(?:[^"\\\\]++|\\\\.)*+"(*SKIP)(*FAIL)|-?\d[\d.eE+-]*+/s', '"$0"', $json);
            if ($quoted === null) {
                throw new MalformedData('The JSON cannot be read: ' . preg_last_error_msg());
            }

            return json_decode($quoted, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new MalformedData('The body is not valid JSON', 0, $e);
        }
    }

    public static function encode(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
