<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Part of a route between two stops. */
final readonly class RouteLeg extends Data
{
    public int|float $distanceMeters;

    public int|float $durationSeconds;

    /** @var list<RouteManeuver> */
    public array $maneuvers;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->durationSeconds = $fields->number('durationSeconds');
        $this->maneuvers = $fields->list('maneuvers', RouteManeuver::class);
    }
}
