<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** A GPS track placed on the roads. */
final readonly class MapMatchResult extends Data
{
    /** @var list<MatchedPoint> */
    public array $points;

    /**
     * GeoJSON LineString, longitude first.
     *
     * @var array<string, mixed>
     */
    public array $geometry;

    /**
     * One entry per continuous stretch: a GPS gap splits the track. `$geometry`
     * joins them all, so draw these to avoid a straight line over the gap.
     *
     * @var list<MatchedSegment>
     */
    public array $segments;

    public int|float $distanceMeters;

    public int|float|null $confidence;

    public string $engine;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->points = $fields->list('points', MatchedPoint::class);
        $this->geometry = $fields->object('geometry');
        $this->segments = $fields->list('segments', MatchedSegment::class);
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->confidence = $fields->maybeNumber('confidence');
        $this->engine = $fields->string('engine');
    }
}
