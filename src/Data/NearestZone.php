<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Closest zone of a point that is in none. */
final readonly class NearestZone extends Data
{
    public string $zone;

    /** Way to its edge. */
    public int|float $distanceMeters;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->zone = $fields->string('zone');
        $this->distanceMeters = $fields->number('distanceMeters');
    }
}
