<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Best order of the stops of one driver. */
final readonly class OptimizeResult extends Data
{
    public Route $route;

    /** @var list<int> */
    public array $waypointOrder;

    /** @var list<OptimizedWaypoint> */
    public array $waypoints;

    public string $engine;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->route = $fields->one('route', Route::class);
        /** @var list<int> $waypointOrder */
        $waypointOrder = $fields->array('waypointOrder');
        $this->waypointOrder = $waypointOrder;
        $this->waypoints = $fields->list('waypoints', OptimizedWaypoint::class);
        $this->engine = $fields->string('engine');
    }
}
