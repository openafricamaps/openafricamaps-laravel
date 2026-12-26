<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Exceptions\OamApiException;
use Throwable;

/**
 * Reads the JSON of an answer. A missing or malformed field is an error rather
 * than an empty value: a distance of 0 would be believed.
 *
 * @internal
 */
final readonly class Fields
{
    /** @param  array<string, mixed>  $raw */
    public function __construct(private array $raw) {}

    public function string(string $key): string
    {
        return $this->maybeString($key) ?? $this->fail($key);
    }

    public function maybeString(string $key): ?string
    {
        $value = $this->raw[$key] ?? null;

        return $value === null || is_string($value) ? $value : $this->fail($key);
    }

    public function int(string $key): int
    {
        return $this->maybeInt($key) ?? $this->fail($key);
    }

    public function maybeInt(string $key): ?int
    {
        $value = $this->raw[$key] ?? null;

        return $value === null || is_int($value) ? $value : $this->fail($key);
    }

    public function number(string $key): int|float
    {
        return $this->maybeNumber($key) ?? $this->fail($key);
    }

    public function maybeNumber(string $key): int|float|null
    {
        $value = $this->raw[$key] ?? null;

        return $value === null || is_int($value) || is_float($value) ? $value : $this->fail($key);
    }

    public function bool(string $key): bool
    {
        return $this->maybeBool($key) ?? $this->fail($key);
    }

    public function maybeBool(string $key): ?bool
    {
        $value = $this->raw[$key] ?? null;

        return $value === null || is_bool($value) ? $value : $this->fail($key);
    }

    public function date(string $key): CarbonImmutable
    {
        return $this->maybeDate($key) ?? $this->fail($key);
    }

    public function maybeDate(string $key): ?CarbonImmutable
    {
        $value = $this->maybeString($key);
        try {
            return $value === null ? null : new CarbonImmutable($value);
        } catch (Throwable) {
            $this->fail($key);
        }
    }

    public function coordinate(string $key): Coordinate
    {
        return $this->maybeCoordinate($key) ?? $this->fail($key);
    }

    public function maybeCoordinate(string $key): ?Coordinate
    {
        $value = $this->raw[$key] ?? null;
        try {
            return $value === null ? null : Coordinate::from(is_array($value) ? $value : []);
        } catch (InvalidArgumentException) {
            $this->fail($key);
        }
    }

    /**
     * @template T of Data
     *
     * @param  class-string<T>  $class
     * @return T
     */
    public function one(string $key, string $class): Data
    {
        return new $class($this->object($key));
    }

    /**
     * @template T of Data
     *
     * @param  class-string<T>  $class
     * @return T|null
     */
    public function maybe(string $key, string $class): ?Data
    {
        return isset($this->raw[$key]) ? $this->one($key, $class) : null;
    }

    /**
     * Empty when the field is missing.
     *
     * @template T of Data
     *
     * @param  class-string<T>  $class
     * @return list<T>
     */
    public function list(string $key, string $class): array
    {
        $items = [];
        foreach ($this->array($key) as $item) {
            if (! is_array($item)) {
                $this->fail($key);
            }
            /** @var array<string, mixed> $item */
            $items[] = new $class($item);
        }

        return $items;
    }

    /** @return list<Coordinate> */
    public function coordinates(string $key): array
    {
        $points = [];
        foreach ($this->array($key) as $item) {
            $points[] = (new self([$key => $item]))->coordinate($key);
        }

        return $points;
    }

    /** @return list<string> */
    public function strings(string $key): array
    {
        return array_values(array_filter($this->array($key), is_string(...)));
    }

    /** @return array<string, mixed> */
    public function object(string $key): array
    {
        $value = $this->raw[$key] ?? null;
        if (! is_array($value)) {
            $this->fail($key);
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * Empty when the field is missing.
     *
     * @return array<array-key, mixed>
     */
    public function array(string $key): array
    {
        $value = $this->raw[$key] ?? [];

        return is_array($value) ? $value : $this->fail($key);
    }

    /**
     * Positions of a GeoJSON LineString.
     *
     * @return list<Coordinate>
     */
    public function line(string $key): array
    {
        $points = [];
        foreach ((new self($this->object($key)))->array('coordinates') as $position) {
            try {
                $points[] = Coordinate::fromGeoJson(is_array($position) ? $position : []);
            } catch (InvalidArgumentException) {
                $this->fail($key);
            }
        }

        return $points;
    }

    private function fail(string $key): never
    {
        throw new OamApiException('INVALID_RESPONSE', "The answer has no valid \"{$key}\" field.", 200);
    }
}
