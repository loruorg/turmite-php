<?php

declare(strict_types=1);

namespace Turmite\Internal;

/**
 * Reads typed fields from an object that Json::decode() returned.
 *
 * @internal
 */
final class Fields
{
    /**
     * @param array<mixed> $values
     */
    private function __construct(private readonly array $values) {}

    /**
     * @throws MalformedData
     */
    public static function of(mixed $value): self
    {
        if (!is_array($value)) {
            throw new MalformedData('The JSON is not an object');
        }

        return new self($value);
    }

    public function has(string $name): bool
    {
        return isset($this->values[$name]);
    }

    public function string(string $name): string
    {
        return $this->optionalString($name) ?? $this->missing($name);
    }

    public function optionalString(string $name): ?string
    {
        $value = $this->values[$name] ?? null;

        return $value === null || is_string($value) ? $value : $this->missing($name);
    }

    public function amount(string $name): string
    {
        return Decimal::plain($this->string($name));
    }

    public function optionalAmount(string $name): ?string
    {
        $value = $this->optionalString($name);

        return $value === null ? null : Decimal::plain($value);
    }

    public function int(string $name): int
    {
        $value = filter_var($this->string($name), FILTER_VALIDATE_INT);

        return is_int($value) ? $value : $this->missing($name);
    }

    public function bool(string $name): bool
    {
        $value = $this->values[$name] ?? null;

        return is_bool($value) ? $value : $this->missing($name);
    }

    public function date(string $name): \DateTimeImmutable
    {
        return $this->optionalDate($name) ?? $this->missing($name);
    }

    public function optionalDate(string $name): ?\DateTimeImmutable
    {
        $value = $this->optionalString($name);
        if ($value === null) {
            return null;
        }

        return \DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.vp', $value) ?: $this->missing($name);
    }

    public function object(string $name): self
    {
        return self::of($this->values[$name] ?? $this->missing($name));
    }

    /**
     * @return list<string>
     */
    public function strings(string $name): array
    {
        return array_map(fn(mixed $item): string => is_string($item) ? $item : $this->missing($name), $this->items($name));
    }

    /**
     * @template T
     *
     * @param callable(self): T $read
     *
     * @return list<T>
     */
    public function list(string $name, callable $read): array
    {
        return array_map(static fn(mixed $item) => $read(self::of($item)), $this->items($name));
    }

    /**
     * Reads an object that has an object in each member.
     *
     * @template T
     *
     * @param callable(self): T $read
     *
     * @return array<string, T>
     */
    public function map(callable $read): array
    {
        $map = [];
        foreach ($this->values as $key => $value) {
            $map[(string) $key] = $read(self::of($value));
        }

        return $map;
    }

    /**
     * @return list<mixed>
     */
    private function items(string $name): array
    {
        $value = $this->values[$name] ?? null;

        return is_array($value) ? array_values($value) : $this->missing($name);
    }

    private function missing(string $name): never
    {
        throw new MalformedData("The field `{$name}` is missing or has the wrong type");
    }
}
