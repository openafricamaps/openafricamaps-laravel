<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Closest points on the roads. */
final readonly class NearestResult extends Data
{
    /** @var list<NearestPoint> */
    public array $points;

    public string $engine;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->points = $fields->list('points', NearestPoint::class);
        $this->engine = $fields->string('engine');
    }
}
