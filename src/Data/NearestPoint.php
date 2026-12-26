<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** A point on a road. */
final readonly class NearestPoint extends Data
{
    public Coordinate $location;

    public int|float $distanceMeters;

    public ?string $name;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->location = $fields->coordinate('location');
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->name = $fields->maybeString('name');
    }
}
