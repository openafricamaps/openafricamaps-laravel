<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\View;

use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Data\Fields;
use OpenAfricaMaps\Laravel\Data\FleetTour;
use OpenAfricaMaps\Laravel\Data\MatchedSegment;
use OpenAfricaMaps\Laravel\Data\Route;

/**
 * A line on `<x-oam-map>`.
 *
 * @phpstan-type LineInput Line|Route|FleetTour|MatchedSegment|array<array-key, mixed>
 */
final readonly class Line
{
    /** @param  list<Coordinate>  $points */
    public function __construct(
        public array $points,
        public string $color = Marker::COLOR,
        public int|float $width = 6,
        public ?string $id = null,
    ) {}

    /**
     * Reads a route, a GeoJSON LineString, positions, or
     * `['points' => …, 'color' => …, 'width' => …, 'id' => …]`.
     *
     * @param  LineInput  $value
     */
    public static function from(self|Route|FleetTour|MatchedSegment|array $value, string $color = Marker::COLOR): self
    {
        if ($value instanceof self) {
            return $value;
        }
        if (! is_array($value) || ! isset($value['points'])) {
            return new self(self::points($value), $color);
        }
        $points = $value['points'];
        $width = $value['width'] ?? null;

        return new self(
            is_array($points) || $points instanceof Route || $points instanceof FleetTour || $points instanceof MatchedSegment
                ? self::points($points)
                : [],
            is_string($value['color'] ?? null) ? $value['color'] : $color,
            is_numeric($width) ? (float) $width : 6,
            is_scalar($value['id'] ?? null) ? (string) $value['id'] : null,
        );
    }

    /**
     * @param  Route|FleetTour|MatchedSegment|array<array-key, mixed>  $line
     * @return list<Coordinate>
     */
    private static function points(Route|FleetTour|MatchedSegment|array $line): array
    {
        if (! is_array($line)) {
            return $line->points();
        }
        if (isset($line['type'])) {
            return (new Fields(['line' => $line]))->line('line');
        }

        return array_map(
            static fn (mixed $point): Coordinate => Coordinate::from($point instanceof Coordinate || is_string($point) ? $point : (array) $point),
            array_values($line),
        );
    }
}
