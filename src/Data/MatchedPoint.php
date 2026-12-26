<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** A GPS point placed on the road. */
final readonly class MatchedPoint extends Data
{
    public Coordinate $location;

    public int|float|null $offsetMeters;

    public ?string $streetName;

    /** Position in the path sent. */
    public int $sourceIndex;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->location = $fields->coordinate('location');
        $this->offsetMeters = $fields->maybeNumber('offsetMeters');
        $this->streetName = $fields->maybeString('streetName');
        $this->sourceIndex = $fields->int('sourceIndex');
    }
}
