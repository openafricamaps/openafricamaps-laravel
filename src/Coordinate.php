<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel;

use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * A position in degrees, latitude first.
 *
 * @phpstan-type CoordinateInput Coordinate|array<array-key, mixed>|string
 *
 * @implements Arrayable<string, float>
 */
final readonly class Coordinate implements Arrayable, JsonSerializable, Stringable
{
    public function __construct(public float $latitude, public float $longitude)
    {
        // Written so that NAN is refused too.
        if (! (abs($latitude) <= 90 && abs($longitude) <= 180)) {
            throw new InvalidArgumentException(sprintf('Impossible position: latitude %F, longitude %F.', $latitude, $longitude));
        }
    }

    /**
     * Reads `[lat, lng]`, `['latitude' => …, 'longitude' => …]`,
     * `['lat' => …, 'lng' => …]` or `'lat,lng'`.
     *
     * @param  CoordinateInput  $value
     */
    public static function from(self|array|string $value): self
    {
        if ($value instanceof self) {
            return $value;
        }
        $pair = is_string($value) ? explode(',', $value) : $value;
        $latitude = $pair['latitude'] ?? $pair['lat'] ?? $pair[0] ?? null;
        $longitude = $pair['longitude'] ?? $pair['lng'] ?? $pair[1] ?? null;
        // Database decimals arrive as strings.
        if (! is_numeric($latitude) || ! is_numeric($longitude) || count($pair) < 2 || isset($pair[2])) {
            throw new InvalidArgumentException(
                "A position is [latitude, longitude], ['latitude' => …, 'longitude' => …] or 'latitude,longitude'.",
            );
        }

        return new self((float) $latitude, (float) $longitude);
    }

    /**
     * GeoJSON writes `[longitude, latitude]`.
     *
     * @param  array<array-key, mixed>  $position
     */
    public static function fromGeoJson(array $position): self
    {
        return self::from([$position[1] ?? null, $position[0] ?? null]);
    }

    /** @return array{float, float} */
    public function toGeoJson(): array
    {
        return [$this->longitude, $this->latitude];
    }

    /** @return array{latitude: float, longitude: float} */
    public function toArray(): array
    {
        return ['latitude' => $this->latitude, 'longitude' => $this->longitude];
    }

    /** @return array{latitude: float, longitude: float} */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /** `latitude,longitude`, as the API reads it. */
    public function __toString(): string
    {
        return self::degrees($this->latitude).','.self::degrees($this->longitude);
    }

    /** Never `1.0E-5`; 8 decimals are about a millimetre. */
    private static function degrees(float $value): string
    {
        $text = rtrim(rtrim(sprintf('%.8F', $value), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
