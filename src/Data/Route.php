<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** A way from one point to another. */
final readonly class Route extends Data
{
    public int|float $distanceMeters;

    public int|float $durationSeconds;

    /**
     * GeoJSON LineString, longitude first.
     *
     * @var array<string, mixed>
     */
    public array $geometry;

    /** @var list<RouteLeg> */
    public array $legs;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->durationSeconds = $fields->number('durationSeconds');
        $this->geometry = $fields->object('geometry');
        $this->legs = $fields->list('legs', RouteLeg::class);
    }

    /**
     * The line, latitude first.
     *
     * @return list<Coordinate>
     */
    public function points(): array
    {
        return (new Fields($this->raw))->line('geometry');
    }
}
