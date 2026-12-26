<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Carbon\CarbonImmutable;
use OpenAfricaMaps\Laravel\Coordinate;

/** Stops of one vehicle, in order. */
final readonly class FleetTour extends Data
{
    /** `id` of the vehicle. */
    public string $vehicle;

    /** @var list<FleetTourStop> */
    public array $stops;

    /** Sum of the `demand` carried. */
    public int|float $load;

    public CarbonImmutable $departure;

    public CarbonImmutable $end;

    /** From departure to end, waits and time on the spot included. */
    public int|float $durationSeconds;

    public int|float $travelSeconds;

    public int|float $distanceMeters;

    /**
     * GeoJSON LineString, longitude first; null with `geometry: false`.
     *
     * @var array<string, mixed>|null
     */
    public ?array $geometry;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->vehicle = $fields->string('vehicle');
        $this->stops = $fields->list('stops', FleetTourStop::class);
        $this->load = $fields->number('load');
        $this->departure = $fields->date('departure');
        $this->end = $fields->date('end');
        $this->durationSeconds = $fields->number('durationSeconds');
        $this->travelSeconds = $fields->number('travelSeconds');
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->geometry = isset($raw['geometry']) ? $fields->object('geometry') : null;
    }

    /**
     * The line, latitude first; empty with `geometry: false`.
     *
     * @return list<Coordinate>
     */
    public function points(): array
    {
        return $this->geometry === null ? [] : (new Fields($this->raw))->line('geometry');
    }
}
