<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Stops shared between several vehicles. */
final readonly class FleetResult extends Data
{
    /**
     * Vehicles with at least one stop.
     *
     * @var list<FleetTour>
     */
    public array $tours;

    /** @var list<UnassignedStop> */
    public array $unassigned;

    /** @var list<string> */
    public array $unusedVehicles;

    public FleetTotals $totals;

    public string $engine;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->tours = $fields->list('tours', FleetTour::class);
        $this->unassigned = $fields->list('unassigned', UnassignedStop::class);
        $this->unusedVehicles = $fields->strings('unusedVehicles');
        $this->totals = $fields->one('totals', FleetTotals::class);
        $this->engine = $fields->string('engine');
    }
}
