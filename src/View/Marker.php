<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\View;

use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Data\GeocodeResult;
use OpenAfricaMaps\Laravel\Data\Place;

/**
 * A point on `<x-oam-map>`. Its label is written under it.
 *
 * @phpstan-import-type CoordinateInput from Coordinate
 *
 * @phpstan-type MarkerInput Marker|Place|GeocodeResult|CoordinateInput
 */
final readonly class Marker
{
    public const COLOR = '#C4502A';

    public function __construct(
        public Coordinate $at,
        public ?string $label = null,
        public string $color = self::COLOR,
        public ?string $id = null,
    ) {}

    /**
     * Reads a place, a geocoding result, a position, or
     * `['at' => …, 'label' => …, 'color' => …, 'id' => …]`. Null for a result without a
     * known position.
     *
     * @param  MarkerInput  $value
     */
    public static function from(self|Place|GeocodeResult|Coordinate|array|string $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }
        if ($value instanceof Place) {
            return new self($value->location, $value->name, id: $value->id);
        }
        if ($value instanceof GeocodeResult) {
            return $value->location === null ? null : new self($value->location, $value->label(), id: $value->id);
        }
        if (! is_array($value) || array_is_list($value)) {
            return new self(Coordinate::from($value));
        }
        $at = $value['at'] ?? $value;
        $label = $value['label'] ?? null;
        $color = $value['color'] ?? null;

        return new self(
            Coordinate::from($at instanceof Coordinate || is_string($at) ? $at : array_diff_key((array) $at, ['label' => true, 'color' => true, 'id' => true])),
            is_scalar($label) ? (string) $label : null,
            is_string($color) ? $color : self::COLOR,
            is_scalar($value['id'] ?? null) ? (string) $value['id'] : null,
        );
    }
}
