<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** A stop, and its place in the tour. */
final readonly class OptimizedWaypoint extends Data
{
    public int $inputIndex;

    public int $tripIndex;

    public Coordinate $location;

    public ?string $name;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->inputIndex = $fields->int('inputIndex');
        $this->tripIndex = $fields->int('tripIndex');
        $this->location = $fields->coordinate('location');
        $this->name = $fields->maybeString('name');
    }
}
