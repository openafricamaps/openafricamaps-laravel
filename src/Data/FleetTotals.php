<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Sums over every tour. */
final readonly class FleetTotals extends Data
{
    public int|float $distanceMeters;

    public int|float $travelSeconds;

    public int|float $durationSeconds;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->travelSeconds = $fields->number('travelSeconds');
        $this->durationSeconds = $fields->number('durationSeconds');
    }
}
