<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** A continuous stretch of a GPS track. */
final readonly class MatchedSegment extends Data
{
    /**
     * GeoJSON LineString, longitude first.
     *
     * @var array<string, mixed>
     */
    public array $geometry;

    public int|float $distanceMeters;

    public int|float|null $confidence;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->geometry = $fields->object('geometry');
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->confidence = $fields->maybeNumber('confidence');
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
