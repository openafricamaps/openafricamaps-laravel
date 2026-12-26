<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\View;

use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Data\IsochroneFeature;
use OpenAfricaMaps\Laravel\Data\Locality;

/**
 * A filled zone on `<x-oam-map>`.
 *
 * @phpstan-type ZoneInput Zone|IsochroneFeature|Locality|array<array-key, mixed>
 */
final readonly class Zone
{
    /** @param  array<array-key, mixed>  $geometry  GeoJSON Polygon or MultiPolygon, longitude first. */
    public function __construct(
        public array $geometry,
        public string $color = Marker::COLOR,
        public int|float $opacity = 0.2,
        public ?string $id = null,
    ) {
        if (! in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true) || ! is_array($geometry['coordinates'] ?? null)) {
            throw new InvalidArgumentException('A zone is a GeoJSON Polygon or MultiPolygon.');
        }
    }

    /**
     * Reads an isochrone, a locality asked with `geometry: true`, a GeoJSON
     * polygon, or `['geometry' => …, 'color' => …, 'opacity' => …, 'id' => …]`.
     * Null for a result without a zone.
     *
     * @param  ZoneInput  $value
     */
    public static function from(self|IsochroneFeature|Locality|array $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }
        if ($value instanceof IsochroneFeature) {
            return $value->geometry === null ? null : new self($value->geometry);
        }
        if ($value instanceof Locality) {
            return $value->boundary === null ? null : new self($value->boundary, id: $value->id);
        }
        if (! array_key_exists('geometry', $value)) {
            return new self($value);
        }
        $geometry = $value['geometry'];
        if ($geometry === null) {
            return null;
        }
        $opacity = $value['opacity'] ?? null;

        return new self(
            is_array($geometry) ? $geometry : [],
            is_string($value['color'] ?? null) ? $value['color'] : Marker::COLOR,
            is_numeric($opacity) ? (float) $opacity : 0.2,
            is_scalar($value['id'] ?? null) ? (string) $value['id'] : null,
        );
    }
}
