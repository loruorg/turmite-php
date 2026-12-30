<?php

declare(strict_types=1);

namespace Turmite\Internal;

/**
 * Writes JSON with sorted keys and no white space. Each number keeps its text, because PHP can write
 * a number such as `1e-6` or `100.0` in another way.
 *
 * @internal
 */
final class CanonicalJson
{
    private const MAX_DEPTH = 512;

    private int $position = 0;

    private function __construct(private readonly string $json) {}

    /**
     * @throws MalformedData
     */
    public static function of(string $json): string
    {
        $parser = new self($json);
        $text = $parser->value(0);
        $parser->space();
        if ($parser->position !== strlen($json)) {
            $parser->fail();
        }

        return $text;
    }

    private function value(int $depth): string
    {
        if ($depth > self::MAX_DEPTH) {
            $this->fail();
        }
        $this->space();

        return match ($this->json[$this->position] ?? '') {
            '{' => $this->object($depth + 1),
            '[' => $this->list($depth + 1),
            '"' => $this->write($this->string()),
            default => $this->match('/\G(?:-?(?:0|[1-9]\d*)(?:\.\d+)?(?:[eE][+-]?\d+)?|true|false|null)/'),
        };
    }

    private function object(int $depth): string
    {
        $members = [];
        ++$this->position;
        if (!$this->next('}')) {
            do {
                $this->space();
                $key = $this->string();
                if (!$this->next(':')) {
                    $this->fail();
                }
                $members[] = [$key, $this->value($depth)];
            } while ($this->next(','));
            if (!$this->next('}')) {
                $this->fail();
            }
        }
        usort($members, static fn(array $a, array $b): int => strcmp($a[0], $b[0]));

        return '{' . implode(',', array_map(fn(array $member): string => $this->write($member[0]) . ':' . $member[1], $members)) . '}';
    }

    private function list(int $depth): string
    {
        $items = [];
        ++$this->position;
        if (!$this->next(']')) {
            do {
                $items[] = $this->value($depth);
            } while ($this->next(','));
            if (!$this->next(']')) {
                $this->fail();
            }
        }

        return '[' . implode(',', $items) . ']';
    }

    private function string(): string
    {
        $value = json_decode($this->match('/\G"(?:[^"\\\\]++|\\\\.)*+"/s'));

        return is_string($value) ? $value : $this->fail();
    }

    private function write(string $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS);
    }

    private function match(string $pattern): string
    {
        if (preg_match($pattern, $this->json, $m, 0, $this->position) !== 1) {
            $this->fail();
        }
        $this->position += strlen($m[0]);

        return $m[0];
    }

    private function next(string $char): bool
    {
        $this->space();
        if (($this->json[$this->position] ?? '') !== $char) {
            return false;
        }
        ++$this->position;

        return true;
    }

    private function space(): void
    {
        $this->position += strspn($this->json, " \t\n\r", $this->position);
    }

    private function fail(): never
    {
        throw new MalformedData('Invalid JSON at byte ' . $this->position);
    }
}
