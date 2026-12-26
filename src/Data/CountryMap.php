<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** How to show a country. */
final readonly class CountryMap extends Data
{
    public ?Coordinate $center;

    public int|float|null $defaultZoom;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->center = $fields->maybeCoordinate('center');
        $this->defaultZoom = $fields->maybeNumber('defaultZoom');
    }
}
